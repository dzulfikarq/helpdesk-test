<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use League\Flysystem\UnableToWriteFile;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AttachmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('attachments');
    }

    public static function allowedRoles(): array
    {
        return [['owner'], ['agent'], ['admin']];
    }

    #[DataProvider('allowedRoles')]
    public function test_authorized_users_can_upload_list_and_download_on_closed_tickets(string $role): void
    {
        $ticket = Ticket::factory()->create(['status' => 'closed']);
        $user = $role === 'owner' ? $ticket->reporter : User::factory()->create(['role' => $role]);
        Sanctum::actingAs($user);
        $file = UploadedFile::fake()->image('screenshot.png');
        $contents = file_get_contents($file->getRealPath());

        $response = $this->postJson("/api/v1/tickets/{$ticket->id}/attachments", ['file' => $file])
            ->assertCreated()
            ->assertJsonStructure(['data' => ['id', 'original_name', 'mime_type', 'size', 'created_at', 'uploader']])
            ->assertJsonPath('data.original_name', 'screenshot.png')
            ->assertJsonPath('data.mime_type', 'image/png')
            ->assertJsonPath('data.size', strlen($contents))
            ->assertJsonPath('data.uploader.id', $user->id)
            ->assertJsonMissingPath('data.path');

        $attachment = Attachment::findOrFail($response->json('data.id'));
        $this->assertSame($ticket->id, $attachment->ticket_id);
        $this->assertSame($user->id, $attachment->user_id);
        Storage::disk('attachments')->assertExists($attachment->path);
        $this->assertSame($contents, Storage::disk('attachments')->get($attachment->path));
        $this->assertNotEquals('screenshot.png', basename($attachment->path));

        $this->getJson("/api/v1/tickets/{$ticket->id}/attachments")
            ->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $attachment->id)->assertJsonMissingPath('data.0.path');

        $download = $this->getJson("/api/v1/attachments/{$attachment->id}/download")
            ->assertOk()->assertDownload('screenshot.png')
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', $download->headers->get('Cache-Control'));
        $this->assertSame($contents, $download->streamedContent());
    }

    public function test_other_user_cannot_upload_list_download_or_view_detail(): void
    {
        $ticket = Ticket::factory()->create();
        $attachment = $this->attachment($ticket);
        Sanctum::actingAs(User::factory()->create());

        $this->postJson("/api/v1/tickets/{$ticket->id}/attachments", ['file' => UploadedFile::fake()->image('x.png')])->assertForbidden();
        $this->getJson("/api/v1/tickets/{$ticket->id}/attachments")->assertForbidden();
        $this->getJson("/api/v1/attachments/{$attachment->id}/download")->assertForbidden();
        $this->getJson("/api/v1/tickets/{$ticket->id}")->assertForbidden();
        $this->assertDatabaseCount('attachments', 1);
    }

    public function test_unauthenticated_requests_are_rejected(): void
    {
        $ticket = Ticket::factory()->create();
        $attachment = $this->attachment($ticket);

        $this->postJson("/api/v1/tickets/{$ticket->id}/attachments", ['file' => UploadedFile::fake()->image('x.png')])->assertUnauthorized();
        $this->getJson("/api/v1/tickets/{$ticket->id}/attachments")->assertUnauthorized();
        $this->getJson("/api/v1/attachments/{$attachment->id}/download")->assertUnauthorized();
    }

    public static function allowedExtensions(): array
    {
        return [['jpg', 'image/jpeg'], ['jpeg', 'image/jpeg'], ['png', 'image/png'], ['pdf', 'application/pdf']];
    }

    #[DataProvider('allowedExtensions')]
    public function test_allowed_file_contents_are_accepted(string $extension, string $mime): void
    {
        $ticket = Ticket::factory()->create();
        Sanctum::actingAs($ticket->reporter);
        $file = $extension === 'pdf'
            ? UploadedFile::fake()->createWithContent('document.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF")
            : UploadedFile::fake()->image("screenshot.{$extension}");

        $this->postJson("/api/v1/tickets/{$ticket->id}/attachments", ['file' => $file])
            ->assertCreated()->assertJsonPath('data.mime_type', $mime);
    }

    public static function invalidFiles(): array
    {
        return [['missing'], ['unsupported'], ['spoofed'], ['wrong-extension'], ['oversized'], ['control-name'], ['long-name'], ['not-a-file']];
    }

    #[DataProvider('invalidFiles')]
    public function test_invalid_upload_is_rejected_without_saving(string $case): void
    {
        $ticket = Ticket::factory()->create();
        Sanctum::actingAs($ticket->reporter);
        $image = UploadedFile::fake()->image('real.png');
        $payload = UploadedFile::fake()->createWithContent('fake.png', '<?php echo "not an image";');
        $file = match ($case) {
            'missing' => null,
            'unsupported' => UploadedFile::fake()->createWithContent('notes.txt', 'not an allowed document'),
            'spoofed' => new UploadedFile($payload->getRealPath(), 'fake.png', 'image/png', null, true),
            'wrong-extension' => UploadedFile::fake()->createWithContent('image.txt', file_get_contents($image->getRealPath())),
            'oversized' => UploadedFile::fake()->image('large.png')->size(5121),
            'control-name' => UploadedFile::fake()->image("bad\nname.png"),
            'long-name' => UploadedFile::fake()->image(str_repeat('x', 256).'.png'),
            'not-a-file' => 'screenshot.png',
        };

        $this->postJson("/api/v1/tickets/{$ticket->id}/attachments", $file ? ['file' => $file] : [])
            ->assertUnprocessable()->assertJsonValidationErrors('file')->assertJsonStructure(['message', 'errors']);
        $this->assertDatabaseCount('attachments', 0);
        $this->assertSame([], Storage::disk('attachments')->allFiles());
    }

    public function test_exact_size_limit_is_accepted(): void
    {
        $ticket = Ticket::factory()->create();
        Sanctum::actingAs($ticket->reporter);
        $this->postJson("/api/v1/tickets/{$ticket->id}/attachments", ['file' => UploadedFile::fake()->image('max.png')->size(5120)])
            ->assertCreated()->assertJsonPath('data.size', 5242880);
    }

    public function test_list_and_detail_only_include_current_ticket_attachments(): void
    {
        $ticket = Ticket::factory()->create();
        $attachment = $this->attachment($ticket);
        $this->attachment(Ticket::factory()->create());
        Sanctum::actingAs($ticket->reporter);

        $this->getJson("/api/v1/tickets/{$ticket->id}/attachments")->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $attachment->id)->assertJsonPath('data.0.uploader.id', $ticket->user_id);
        $this->getJson("/api/v1/tickets/{$ticket->id}")->assertOk()->assertJsonCount(1, 'data.attachments')
            ->assertJsonPath('data.attachments.0.id', $attachment->id)->assertJsonMissingPath('data.attachments.0.path');
    }

    public function test_empty_list_and_detail_return_arrays(): void
    {
        $ticket = Ticket::factory()->create();
        Sanctum::actingAs($ticket->reporter);
        $this->getJson("/api/v1/tickets/{$ticket->id}/attachments")->assertOk()->assertExactJson(['data' => []]);
        $this->getJson("/api/v1/tickets/{$ticket->id}")->assertOk()->assertJsonPath('data.attachments', []);
    }

    public function test_ticket_list_has_counts_including_zero(): void
    {
        $ticket = Ticket::factory()->create();
        $empty = Ticket::factory()->for($ticket->reporter, 'reporter')->create();
        $this->attachment($ticket);
        $this->attachment($ticket);
        Sanctum::actingAs($ticket->reporter);

        $tickets = collect($this->getJson('/api/v1/tickets')->assertOk()->json('data'))->keyBy('id');
        $this->assertSame(2, $tickets[$ticket->id]['attachments_count']);
        $this->assertSame(0, $tickets[$empty->id]['attachments_count']);
    }

    public function test_missing_file_returns_404_only_after_authorization(): void
    {
        $ticket = Ticket::factory()->create();
        $attachment = $this->attachment($ticket);
        Storage::disk('attachments')->delete($attachment->path);
        Sanctum::actingAs($ticket->reporter);
        $this->getJson("/api/v1/attachments/{$attachment->id}/download")->assertNotFound()
            ->assertJsonPath('message', 'Attachment file not found.');
        Sanctum::actingAs(User::factory()->create());
        $this->getJson("/api/v1/attachments/{$attachment->id}/download")->assertForbidden();
    }

    public function test_duplicate_and_unicode_names_preserve_original_and_get_unique_paths(): void
    {
        $ticket = Ticket::factory()->create();
        Sanctum::actingAs($ticket->reporter);
        foreach (range(1, 2) as $ignored) {
            $this->postJson("/api/v1/tickets/{$ticket->id}/attachments", ['file' => UploadedFile::fake()->image('bukti résumé.png')])
                ->assertCreated()->assertJsonPath('data.original_name', 'bukti résumé.png');
        }
        $this->assertCount(2, array_unique($ticket->attachments()->pluck('path')->all()));
        $attachment = $ticket->attachments()->first();
        $download = $this->getJson("/api/v1/attachments/{$attachment->id}/download")->assertOk()->assertDownload();
        $this->assertStringContainsString("filename*=utf-8''".rawurlencode('bukti résumé.png'), $download->headers->get('Content-Disposition'));
    }

    public function test_database_failure_removes_saved_file(): void
    {
        $ticket = Ticket::factory()->create();
        // Authorized staff identity with no DB row forces a real uploader FK violation.
        Sanctum::actingAs(User::factory()->agent()->make(['id' => 999999]));

        $this->postJson("/api/v1/tickets/{$ticket->id}/attachments", ['file' => UploadedFile::fake()->image('x.png')])
            ->assertStatus(503)->assertJsonPath('message', 'Attachment could not be saved. Please try again.');
        $this->assertDatabaseCount('attachments', 0);
        $this->assertSame([], Storage::disk('attachments')->allFiles());
    }

    public function test_storage_failure_does_not_create_metadata_or_expose_paths(): void
    {
        $ticket = Ticket::factory()->create();
        Sanctum::actingAs($ticket->reporter);
        Storage::shouldReceive('disk')->with('attachments')->andReturn($disk = \Mockery::mock(FilesystemAdapter::class));
        $disk->shouldReceive('putFileAs')->andThrow(UnableToWriteFile::atLocation('/private/internal/path'));

        $this->postJson("/api/v1/tickets/{$ticket->id}/attachments", ['file' => UploadedFile::fake()->image('x.png')])
            ->assertStatus(503)->assertJsonPath('message', 'Attachment could not be saved. Please try again.');
        $this->assertDatabaseCount('attachments', 0);
    }

    public function test_download_accepts_real_bearer_token(): void
    {
        $ticket = Ticket::factory()->create();
        $attachment = $this->attachment($ticket);
        $token = $ticket->reporter->createToken('attachment-test')->plainTextToken;

        $this->withToken($token)->getJson("/api/v1/attachments/{$attachment->id}/download")
            ->assertOk()->assertDownload('document.pdf');
    }

    public function test_attachment_disk_is_private_and_has_no_serving_route(): void
    {
        $this->assertSame('private', config('filesystems.disks.attachments.visibility'));
        $this->assertFalse(config('filesystems.disks.attachments.serve'));
        $this->assertNull(config('filesystems.disks.attachments.url'));
        $this->assertStringNotContainsString(public_path(), config('filesystems.disks.attachments.root'));
    }

    public function test_profile_cannot_escalate_role_to_download_another_users_attachment(): void
    {
        $ticket = Ticket::factory()->create();
        $attachment = $this->attachment($ticket);
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->patchJson('/api/v1/auth/me', ['name' => 'Updated', 'role' => 'admin', 'id' => $ticket->user_id])
            ->assertOk()->assertJsonPath('data.role', 'user')->assertJsonPath('data.id', $user->id);
        $this->getJson("/api/v1/attachments/{$attachment->id}/download")->assertForbidden();
    }

    public function test_regular_user_cannot_escalate_through_admin_role_endpoint_to_download_attachment(): void
    {
        $ticket = Ticket::factory()->create();
        $attachment = $this->attachment($ticket);
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->patchJson("/api/v1/admin/users/{$user->id}/role", ['role' => 'admin'])->assertForbidden();
        $this->assertSame('user', $user->fresh()->role->value);
        $this->getJson("/api/v1/attachments/{$attachment->id}/download")->assertForbidden();
    }

    public function test_search_cannot_bypass_visibility_to_expose_attachment_counts(): void
    {
        $ticket = Ticket::factory()->create();
        $this->attachment($ticket);
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/v1/tickets?'.http_build_query(['q' => "' OR 1=1 -- "]))
            ->assertOk()->assertExactJson(['data' => []]);
    }

    private function attachment(Ticket $ticket): Attachment
    {
        $path = $ticket->id.'/'.uniqid().'.pdf';
        $contents = "%PDF-1.4\n%%EOF";
        Storage::disk('attachments')->put($path, $contents);

        return $ticket->attachments()->create([
            'user_id' => $ticket->user_id,
            'original_name' => 'document.pdf',
            'path' => $path,
            'mime_type' => 'application/pdf',
            'size' => strlen($contents),
        ]);
    }
}
