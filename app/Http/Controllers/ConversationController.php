<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Product;
use Illuminate\Http\Request;

class ConversationController extends Controller
{
    /**
     * Get user's conversations
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $conversations = Conversation::with([
            'buyer:id,name',
            'seller:id,name',
            'product:id,name',
            'messages' => function ($query) {
                $query->latest()->limit(1);
            },
        ])
        ->where(function ($query) use ($user) {
            $query->where('buyer_id', $user->id)
                  ->orWhere('seller_id', $user->id);
        })
        ->latest('updated_at')
        ->get();

        return response()->json([
            'status' => true,
            'conversations' => $conversations,
        ]);
    }


    /**
     * Create or get conversation
     */
    public function store(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
        ]);

        $user = $request->user();

        $product = Product::findOrFail($request->product_id);

        /*
        |--------------------------------------------------------------------------
        | Seller = product owner
        |--------------------------------------------------------------------------
        */

        $sellerId = $product->user_id;

        /*
        |--------------------------------------------------------------------------
        | User cannot chat with himself
        |--------------------------------------------------------------------------
        */

        if ($sellerId == $user->id) {
            return response()->json([
                'status' => false,
                'message' => 'You cannot create a conversation with yourself.',
            ], 422);
        }

        /*
        |--------------------------------------------------------------------------
        | Find existing conversation
        |--------------------------------------------------------------------------
        */

        $conversation = Conversation::firstOrCreate(
            [
                'buyer_id' => $user->id,
                'seller_id' => $sellerId,
                'product_id' => $product->id,
            ]
        );

        $conversation->load([
            'buyer:id,name',
            'seller:id,name',
            'product:id,name',
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Conversation ready.',
            'conversation' => $conversation,
        ], 200);
    }


    /**
     * Show one conversation
     */
    public function show(Request $request, Conversation $conversation)
    {
        $user = $request->user();

        /*
        |--------------------------------------------------------------------------
        | Security: only buyer or seller can access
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

        $conversation->load([
            'buyer:id,name',
            'seller:id,name',
            'product:id,name',
            'messages.sender:id,name',
        ]);

        return response()->json([
            'status' => true,
            'conversation' => $conversation,
        ]);
    }
}