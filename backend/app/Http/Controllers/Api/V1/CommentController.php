<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCommentRequest;
use App\Models\Comment;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;

class CommentController extends Controller
{
    public function store(StoreCommentRequest $request, Ticket $ticket): JsonResponse
    {
        $comment = new Comment(['body' => $request->validated('body')]);
        $comment->ticket()->associate($ticket);
        $comment->author()->associate($request->user());
        $comment->save();

        return response()->json([
            'success' => true,
            'comment' => $comment->load('author'),
        ]);
    }
}
