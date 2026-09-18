<?php

namespace App\Http\Controllers;

use App\Events\MessageSent;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Product;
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
            (int) $conversation->buyer_id !== (int) $user->id &&
            (int) $conversation->seller_id !== (int) $user->id
        ) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthorized.',
            ], 403);
        }

        /*
        |--------------------------------------------------------------------------
        | Messages
        |--------------------------------------------------------------------------
        */

        $messages = $conversation
            ->messages()
            ->with([
                'sender:id,name,avatar',
                'product:id,name,price',
                'product.media',
            ])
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
            (int) $conversation->buyer_id !== (int) $user->id &&
            (int) $conversation->seller_id !== (int) $user->id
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

            'product_id' => [
                'nullable',
                'integer',
                'exists:products,id',
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | Product
        |--------------------------------------------------------------------------
        */

        $productId = $validated['product_id'] ?? null;

        \Log::info('CHAT MESSAGE PRODUCT', [
            'request_product_id' => $request->input('product_id'),
            'validated_product_id' => $productId,
        ]);

        /*
        |--------------------------------------------------------------------------
        | Create message
        |--------------------------------------------------------------------------
        */

        $message = $conversation->messages()->create([
            'sender_id' => $user->id,
            'message' => trim($validated['message']),
            'product_id' => $productId,
            'read_at' => null,
        ]);

        /*
        |--------------------------------------------------------------------------
        | Load complete message
        |--------------------------------------------------------------------------
        */

        $message->load([
            'sender:id,name,avatar',
            'product:id,name,price',
            'product.media',
        ]);

        \Log::info('CHAT MESSAGE CREATED', [
            'message_id' => $message->id,
            'product_id' => $message->product_id,
            'product' => $message->product?->id,
        ]);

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