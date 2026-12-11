<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAttachmentRequest;
use App\Http\Resources\AttachmentResource;
use App\Models\Attachment;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class AttachmentController extends Controller
{
    public function index(Ticket $ticket): AnonymousResourceCollection
    {
        Gate::authorize('view', $ticket);

        return AttachmentResource::collection($ticket->attachments()->with('uploader')->orderBy('id')->get());
    }

    public function store(StoreAttachmentRequest $request, Ticket $ticket): JsonResponse
    {
        $file = $request->file('file');
        $disk = Storage::disk('attachments');
        $path = null;

        try {
            $path = $file->store((string) $ticket->id, 'attachments');
            if ($path === false) {
                abort(503, 'Attachment could not be saved. Please try again.');
            }

            $attachment = DB::transaction(fn () => $ticket->attachments()->create([
                'user_id' => $request->user()->id,
                'original_name' => $file->getClientOriginalName(),
                'path' => $path,
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
            ]));
        } catch (Throwable $exception) {
            if ($path) {
                try {
                    $disk->delete($path);
                } catch (Throwable $cleanupException) {
                    report($cleanupException);
                }
            }

            report($exception);
            abort(503, 'Attachment could not be saved. Please try again.');
        }

        return (new AttachmentResource($attachment->load('uploader')))->response()->setStatusCode(201);
    }

    public function download(Attachment $attachment): StreamedResponse
    {
        Gate::authorize('view', $attachment->ticket);
        $disk = Storage::disk('attachments');
        abort_unless($disk->exists($attachment->path), 404, 'Attachment file not found.');

        return $disk->download($attachment->path, $attachment->original_name, [
            'Content-Type' => $attachment->mime_type,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
