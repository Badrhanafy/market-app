<?php

namespace App\Http\Controllers\Api\Conversation;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use Illuminate\Http\Request;

class ConversationController extends Controller
{
    /**
     * Get authenticated user's conversations
     */
    public function index(Request $request)
    {
        $user = $request->user();

     $conversations = Conversation::query()
    ->where(function ($query) use ($user) {
        $query
            ->where('buyer_id', $user->id)
            ->orWhere('seller_id', $user->id);
    })
    ->with([
        'buyer:id,name,avatar',
        'seller:id,name,avatar',
        'lastMessage.sender:id,name,avatar',
        'lastMessage.product:id,name,price',
        'lastMessage.product.media',
    ])
    ->withCount([
        'messages as unread_messages_count' => function ($query) use ($user) {
            $query
                ->whereNull('read_at')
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
     * Create or get conversation between authenticated user and seller.
     *
     * Conversation is unique by buyer/seller pair.
     * Product is NOT part of the conversation.
     */
    public function store(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'seller_id' => [
                'required',
                'integer',
                'exists:users,id',
            ],

            'product_id' => [
                'nullable',
                'integer',
                'exists:products,id',
            ],
        ]);

        $sellerId = (int) $validated['seller_id'];

        /*
        |--------------------------------------------------------------------------
        | Prevent self conversation
        |--------------------------------------------------------------------------
        */

        if ($sellerId === (int) $user->id) {
            return response()->json([
                'status' => false,
                'message' => 'You cannot create a conversation with yourself.',
            ], 422);
        }

        /*
        |--------------------------------------------------------------------------
        | Find existing conversation
        |--------------------------------------------------------------------------
        |
        | We support both directions:
        |
        | user A -> user B
        | user B -> user A
        |
        | This guarantees ONE conversation between the two users.
        |
        */

        $conversation = Conversation::query()
            ->where(function ($query) use ($user, $sellerId) {
                $query
                    ->where(function ($q) use ($user, $sellerId) {
                        $q->where('buyer_id', $user->id)
                            ->where('seller_id', $sellerId);
                    })
                    ->orWhere(function ($q) use ($user, $sellerId) {
                        $q->where('buyer_id', $sellerId)
                            ->where('seller_id', $user->id);
                    });
            })
            ->first();

        $created = false;

        /*
        |--------------------------------------------------------------------------
        | Create conversation if it doesn't exist
        |--------------------------------------------------------------------------
        */

        if (!$conversation) {
            $conversation = Conversation::create([
                'buyer_id' => $user->id,
                'seller_id' => $sellerId,
                'last_message_at' => null,
            ]);

            $created = true;
        }

        /*
        |--------------------------------------------------------------------------
        | Load conversation data
        |--------------------------------------------------------------------------
        */

     $conversation->load([
    'buyer:id,name,avatar',
    'seller:id,name,avatar',
    'lastMessage.sender:id,name,avatar',
    'lastMessage.product:id,name,price',
    'lastMessage.product.media',
]);

        return response()->json([
            'status' => true,
            'message' => 'Conversation ready.',
            'conversation' => $conversation,
            'created' => $created,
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

        /*
        |--------------------------------------------------------------------------
        | Authorization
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
        | Load conversation
        |--------------------------------------------------------------------------
        */

        $conversation->load([
            'buyer:id,name,avatar',
            'seller:id,name,avatar',
            'lastMessage.sender:id,name,avatar',
            'lastMessage.product:id,name,price',
        ]);

        /*
        |--------------------------------------------------------------------------
        | Unread messages count
        |--------------------------------------------------------------------------
        */

        $conversation->loadCount([
            'messages as unread_messages_count' => function ($query) use ($user) {
                $query
                    ->whereNull('read_at')
                    ->where('sender_id', '!=', $user->id);
            },
        ]);

        return response()->json([
            'status' => true,
            'conversation' => $conversation,
        ]);
    }
}