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
            $conversation->buyer_id !== $user->id &&
            $conversation->seller_id !== $user->id
        ) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthorized.',
            ], 403);
        }

        $messages = $conversation
            ->messages()
            ->with('sender:id,name,avatar')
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
        | DEBUG
        |--------------------------------------------------------------------------
        */

        \Log::info('CHAT SEND AUTH USER', [
            'user_id' => $user?->id,
            'user_name' => $user?->name,
            'conversation_id' => $conversation->id,
            'buyer_id' => $conversation->buyer_id,
            'seller_id' => $conversation->seller_id,
        ]);


        /*
        |--------------------------------------------------------------------------
        | Security
        |--------------------------------------------------------------------------
        */

        if (
            $conversation->buyer_id !== $user->id &&
            $conversation->seller_id !== $user->id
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
            'sender_id' => $user->id,
            'message' => trim($validated['message']),
        ]);


        /*
        |--------------------------------------------------------------------------
        | Load sender
        |--------------------------------------------------------------------------
        */

        $message->load(
            'sender:id,name,avatar'
        );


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

        broadcast(
            new MessageSent($message)
        )->toOthers();


        /*
        |--------------------------------------------------------------------------
        | Response
        |--------------------------------------------------------------------------
        */

        return response()->json([
            'status' => true,
            'message' => 'Message sent.',
            'data' => $message,
        ], 201);
    }
}