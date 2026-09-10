<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductLike;
use Illuminate\Http\Request;

class ProductLikeController extends Controller
{
    public function toggle(Request $request, Product $product)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'message' => 'Unauthenticated.'
            ], 401);
        }

        $like = ProductLike::where('user_id', $user->id)
            ->where('product_id', $product->id)
            ->first();

        if ($like) {
            // Unlike
            $like->delete();

            return response()->json([
                'liked' => false,
                'likes_count' => ProductLike::where(
                    'product_id',
                    $product->id
                )->count(),
                'message' => 'Product unliked successfully',
            ]);
        }

        // Like
        ProductLike::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);

        return response()->json([
            'liked' => true,
            'likes_count' => ProductLike::where(
                'product_id',
                $product->id
            )->count(),
            'message' => 'Product liked successfully',
        ]);
    }
}