<?php

namespace App\Http\Controllers;

use App\Events\MessageSent;
use App\Models\Conversation;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    /**
     * Get messages
     */
    public function index(
        Request $request,
        Conversation $conversation
    ) {
        $user = $request->user();

        /*
        |--------------------------------------------------------------------------
        | Security
        |--------------------------------------------------------------------------
        */

        if (
            $conversation->buyer_id !== 1 &&
            $conversation->seller_id !== 1
        ) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthorized.',
            ], 403);
        }

        $messages = $conversation
            ->messages()
            ->with('sender:id,name')
            ->oldest()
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

        /*
        |--------------------------------------------------------------------------
        | Security
        |--------------------------------------------------------------------------
        */

        if (
            $conversation->buyer_id !== 1 &&
            $conversation->seller_id !== 1
        ) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthorized.',
            ], 403);
        }

        /*
        |--------------------------------------------------------------------------
        | Validate
        |--------------------------------------------------------------------------
        */

        $validated = $request->validate([
            'message' => [
                'required',
                'string',
                'max:5000',
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | Create message
        |--------------------------------------------------------------------------
        */

        $message = $conversation->messages()->create([
            'sender_id' => 1,
            'message' => $validated['message'],
        ]);

        $message->load('sender:id,name');

        /*
        |--------------------------------------------------------------------------
        | Update conversation
        |--------------------------------------------------------------------------
        */

        $conversation->touch();

        /*
        |--------------------------------------------------------------------------
        | Broadcast
        |--------------------------------------------------------------------------
        */

        broadcast(new MessageSent($message))->toOthers();

        return response()->json([
            'status' => true,
            'message' => 'Message sent.',
            'data' => $message,
        ], 201);
    }
}