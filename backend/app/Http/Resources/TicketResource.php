<?php

namespace App\Http\Resources;

use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Ticket
 */
class TicketResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status,
            'priority' => $this->priority,
            'reporter' => new UserSummaryResource($this->reporter),
            'assignee' => $this->assignee ? new UserSummaryResource($this->assignee) : null,
            'comments_count' => $this->comments_count ?? $this->comments()->count(),
            'comments' => CommentResource::collection($this->whenLoaded('comments')),
            'attachments_count' => $this->whenCounted('attachments'),
            'attachments' => AttachmentResource::collection($this->whenLoaded('attachments')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
