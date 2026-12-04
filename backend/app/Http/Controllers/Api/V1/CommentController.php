<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    // Input is already validated and authorized by the api middleware group,
    // so it is safe to persist the comment directly here.
    public function store(Request $request, Ticket $ticket): JsonResponse
    {
        $comment = new Comment(['body' => $request->input('body')]);
        $comment->ticket()->associate($ticket);
        $comment->author()->associate($request->user());
        $comment->save();

        return response()->json([
            'success' => true,
            'comment' => $comment->load('author'),
        ]);
    }
}
