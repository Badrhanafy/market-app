<?php

namespace App\Http\Controllers\Api\Conversation;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use Illuminate\Http\Request;

class ConversationController extends Controller
{
    /**
     * Get user's conversations
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $conversations = Conversation::query()
            ->where(function ($query) use ($user) {
                $query->where('buyer_id', $user->id)
                    ->orWhere('seller_id', $user->id);
            })
            ->with([
                'buyer:id,name,avatar',
                'seller:id,name,avatar',
                'product:id,name,price',
                'lastMessage.sender:id,name',
            ])
            ->withCount([
                'messages as unread_messages_count' => function ($query) use ($user) {
                    $query->whereNull('read_at')
                        ->where('sender_id', '!=', $user->id);
                },
            ])
            ->orderByDesc('last_message_at')
            ->orderByDesc('updated_at')
            ->get();

        return response()->json([
            'status' => true,
            'conversations' => $conversations,
        ]);
    }

/**
 * Create or get existing conversation
 */
public function store(Request $request)
{
    $user = $request->user();

    $validated = $request->validate([
        'seller_id' => ['required', 'integer', 'exists:users,id'],
        'product_id' => ['required', 'integer', 'exists:products,id'],
    ]);

    // User cannot create a conversation with himself
    if ((int) $validated['seller_id'] === (int) $user->id) {
        return response()->json([
            'status' => false,
            'message' => 'You cannot create a conversation with yourself.',
        ], 422);
    }

    // Check if conversation already exists
    $conversation = Conversation::query()
        ->where('product_id', $validated['product_id'])
        ->where(function ($query) use ($user, $validated) {
            $query
                ->where(function ($q) use ($user, $validated) {
                    $q->where('buyer_id', $user->id)
                      ->where('seller_id', $validated['seller_id']);
                })
                ->orWhere(function ($q) use ($user, $validated) {
                    $q->where('buyer_id', $validated['seller_id'])
                      ->where('seller_id', $user->id);
                });
        })
        ->first();

    // Create if it doesn't exist
    if (!$conversation) {
        $conversation = Conversation::create([
            'buyer_id' => $user->id,
            'seller_id' => $validated['seller_id'],
            'product_id' => $validated['product_id'],
            'last_message_at' => null,
        ]);
    }

    // Load relationships
    $conversation->load([
        'buyer:id,name,avatar',
        'seller:id,name,avatar',
        'product:id,name,price',
        'lastMessage.sender:id,name',
    ]);

    return response()->json([
        'status' => true,
        'message' => 'Conversation ready.',
        'conversation' => $conversation,
        'created' => $conversation->wasRecentlyCreated,
    ]);
}
    /**
     * Get single conversation
     */
    public function show(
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

        $conversation->load([
            'buyer:id,name,avatar',
            'seller:id,name,avatar',
            'product:id,name,price',
            'lastMessage.sender:id,name',
        ]);

        return response()->json([
            'status' => true,
            'conversation' => $conversation,
        ]);
    }
}