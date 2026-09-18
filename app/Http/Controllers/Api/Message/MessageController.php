<?php

namespace App\Http\Controllers\Api\Conversation;

use App\Events\MessageSent;
use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Product;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    /**
     * Get conversation messages.
     */
    public function index(
        Request $request,
        Conversation $conversation
    ) {
        $user = $request->user();

        $this->authorizeConversation(
            $conversation,
            $user->id
        );

        $messages = $conversation
            ->messages()
            ->with([
                'sender:id,name,avatar',
                'product:id,name,price',
                'product.media',
            ])
            ->orderBy('created_at')
            ->get();

        return response()->json([
            'status' => true,
            'messages' => $messages,
        ]);
    }

    /**
     * Send message.
     */
public function store(
    Request $request,
    Conversation $conversation
) {
    $user = $request->user();

    $this->authorizeConversation(
        $conversation,
        $user->id
    );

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

    $productId = $validated['product_id'] ?? null;
\Log::info('CHAT MESSAGE DEBUG', [
    'request_product_id' => $request->input('product_id'),
    'validated_product_id' => $validated['product_id'] ?? null,
    'product_id' => $productId,
]);
    $message = Message::create([
        'conversation_id' => $conversation->id,
        'sender_id' => $user->id,
        'message' => $validated['message'],
        'product_id' => $productId,
        'read_at' => null,
    ]);

    $conversation->update([
        'last_message_at' => now(),
    ]);

    $message->load([
        'sender:id,name,avatar',
        'product:id,name,price',
        'product.media',
    ]);

    broadcast(
        new MessageSent($message)
    )->toOthers();

    return response()->json([
        'status' => true,
        'message' => 'Message sent successfully.',
        'data' => $message,
    ], 201);
}

    /**
     * Authorization helper.
     */
    private function authorizeConversation(
        Conversation $conversation,
        int $userId
    ): void {
        if (
            (int) $conversation->buyer_id !== $userId &&
            (int) $conversation->seller_id !== $userId
        ) {
            abort(
                response()->json([
                    'status' => false,
                    'message' => 'Unauthorized.',
                ], 403)
            );
        }
    }
}