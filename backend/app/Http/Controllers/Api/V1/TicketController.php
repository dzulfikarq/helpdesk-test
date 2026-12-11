<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ManageTicketRequest;
use App\Http\Requests\UpdateTicketRequest;
use App\Http\Resources\TicketResource;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

class TicketController extends Controller
{
    /**
     * List of tickets visible to the current user, with optional filters.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Ticket::query()->visibleTo($request->user())
            ->with(['reporter', 'assignee'])->withCount(['comments', 'attachments']);

        if ($request->filled('q')) {
            $query->where('title', 'like', '%'.$request->query('q').'%');
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->query('priority'));
        }

        if ($request->filled('assigned_to')) {
            $query->where('assigned_to', $request->query('assigned_to'));
        }

        $tickets = $query->orderBy('created_at', 'desc')->orderBy('id', 'desc')->get();

        return TicketResource::collection($tickets);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'title' => 'required',
        ]);

        $ticket = Ticket::create(array_merge($request->all(), [
            'user_id' => $request->user()->id,
        ]));

        Log::info('ticket.created', ['ticket_id' => $ticket->id, 'user_id' => $request->user()->id]);

        return response()->json($ticket);
    }

    public function show(Ticket $ticket): TicketResource
    {
        Gate::authorize('view', $ticket);

        return new TicketResource($ticket->load(['reporter', 'assignee', 'comments.author', 'attachments.uploader'])
            ->loadCount(['comments', 'attachments']));
    }

    /**
     * Reporter-editable fields (title, description, priority).
     */
    public function update(UpdateTicketRequest $request, Ticket $ticket): TicketResource
    {
        $ticket->update($request->validated());

        return new TicketResource($ticket);
    }

    /**
     * Staff-only: change status and/or assignment.
     */
    public function manage(ManageTicketRequest $request, Ticket $ticket): JsonResponse
    {
        $data = $request->validated();

        if (array_key_exists('status', $data)) {
            $ticket->status = $data['status'];
        }

        if (array_key_exists('assigned_to', $data)) {
            $ticket->assigned_to = $data['assigned_to'];
        }

        $ticket->save();

        Log::info('ticket.managed', [
            'ticket_id' => $ticket->id,
            'user_id' => $request->user()->id,
            'changes' => array_keys($data),
        ]);

        return response()->json(['message' => 'Ticket updated']);
    }
}
