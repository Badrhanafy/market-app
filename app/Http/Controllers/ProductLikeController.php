<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductLike;
use App\Notifications\ProductLikedNotification;
use Illuminate\Http\Request;

class ProductLikeController extends Controller
{
   public function toggleLike(Request $request, Product $product)
{
    $user = $request->user();

    $result = DB::transaction(function () use ($product, $user) {

        $existing = ProductLike::where('user_id', $user->id)
            ->where('product_id', $product->id)
            ->first();

        if ($existing) {
            $existing->delete();

            return [
                'liked' => false,
                'likes_count' => ProductLike::where(
                    'product_id',
                    $product->id
                )->count(),
            ];
        }

        ProductLike::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);

        return [
            'liked' => true,
            'likes_count' => ProductLike::where(
                'product_id',
                $product->id
            )->count(),
        ];
    });

    // ONLY when liked
    if ($result['liked']) {

        $owner = $product->user;

        if ($owner && $owner->id !== $user->id) {

            $owner->notify(
                new ProductLikedNotification(
                    $user,
                    $product
                )
            );
        }
    }

    return response()->json([
        'status' => true,
        'success' => true,
        'liked' => $result['liked'],
        'likes_count' => $result['likes_count'],
        'message' => $result['liked']
            ? 'Product liked'
            : 'Product unliked',
    ]);
}
}

