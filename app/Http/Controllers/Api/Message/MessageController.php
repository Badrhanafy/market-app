<?php

namespace App\Http\Controllers\Api\Conversation;

use App\Events\MessageSent;
use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    /**
     * Get conversation messages
     */
    public function index(
        Request $request,
        Conversation $conversation
    ) {
        $user = $request->user();

        if (
            $conversation->buyer_id !== $user->id &&
            $conversation->seller_id !== $user->id
        ) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthorized.',
            ], 403);
        }

        $messages = $conversation->messages()
            ->with('sender:id,name,avatar')
            ->orderBy('created_at')
            ->get();

        return response()->json([
            'status' => true,
            'messages' => $messages,
        ]);
    }

    /**
     * Send message
     */
    public function store(
        Request $request,
        Conversation $conversation
    ) {
        $user = $request->user();

        if (
            $conversation->buyer_id !== $user->id &&
            $conversation->seller_id !== $user->id
        ) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthorized.',
            ], 403);
        }

        $validated = $request->validate([
            'body' => [
                'required',
                'string',
                'max:5000',
            ],
        ]);

        $message = $conversation->messages()->create([
            'sender_id' => $user->id,
            'body' => trim($validated['body']),
        ]);

        $message->load('sender:id,name,avatar');

        $conversation->update([
            'last_message_at' => $message->created_at,
        ]);

        broadcast(new MessageSent($message))->toOthers();

        return response()->json([
            'status' => true,
            'message' => 'Message sent.',
            'data' => $message,
        ], 201);
    }
}