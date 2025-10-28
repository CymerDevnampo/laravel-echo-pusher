<?php

namespace App\Http\Controllers;

use App\Events\MessageSent;
use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MessageController extends Controller
{
    public function index()
    {
        $users = \App\Models\User::all();
        return view('chat', compact('users'));
    }

    public function send(Request $request)
    {
        $request->validate([
            'message' => 'required',
            'receiver_id' => 'required|exists:users,id'
        ]);

        $message = \App\Models\Message::create([
            'sender_id' => auth()->id(),
            'receiver_id' => $request->receiver_id,
            'message' => $request->message,
        ])->load('sender');

        broadcast(new \App\Events\MessageSent($message))->toOthers();

        return response()->json(['message' => $message]);
    }

    public function fetch($receiverId)
    {
        $messages = \App\Models\Message::with('sender')
            ->where(function ($q) use ($receiverId) {
                $q->where('sender_id', auth()->id())->where('receiver_id', $receiverId);
            })->orWhere(function ($q) use ($receiverId) {
                $q->where('sender_id', $receiverId)->where('receiver_id', auth()->id());
            })
            ->orderBy('created_at', 'asc')
            ->get();

        return response()->json($messages);
    }

}
