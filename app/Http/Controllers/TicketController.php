<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    // USER: GET own tickets
    public function index()
    {
        $tickets = Ticket::where('user_id', auth()->id())->get();

        return response()->json($tickets);
    }

    // USER: CREATE ticket
    public function store(Request $request)
    {
        $request->validate([
            'title'       => 'required',
            'description' => 'required',
        ]);

        $ticket = Ticket::create([
            'user_id'     => auth()->id(),
            'title'       => $request->title,
            'description' => $request->description,
        ]);

        return response()->json($ticket, 201);
    }

    // USER: UPDATE ticket
    public function update(Request $request, Ticket $ticket)
    {
        if ($ticket->user_id !== auth()->id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $ticket->update($request->only('title', 'description'));

        return response()->json($ticket);
    }

    // USER: CLOSE ticket
    public function close(Ticket $ticket)
    {
        if ($ticket->user_id !== auth()->id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $ticket->update(['status' => 'closed']);

        return response()->json(['message' => 'Ticket closed']);
    }

    // ADMIN: LIST all tickets
    public function adminList()
    {
        return response()->json(Ticket::all());
    }

    // ADMIN: CHANGE ticket status
    public function changeStatus(Request $request, Ticket $ticket)
    {
        $request->validate([
            'status' => 'required|in:open,in_progress,closed',
        ]);

        $ticket->update(['status' => $request->status]);

        return response()->json(['message' => 'Status updated']);
    }
}
