<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Notifications\ProductLikedNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Product;
use App\Models\ProductLike;
use App\Models\Category;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Get All Products
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $userId = $request->user()?->id;

        $products = Product::with([
            'user:id,name,avatar,city',
            'category:id,name,icon',
            'media'
        ])
        ->withCount('likes')                  // ⬅ live likes_count
        ->latest()
        ->paginate(20);

        // Attach is_liked to each product in the page
        $products->getCollection()->transform(function ($product) use ($userId) {
            $product->is_liked = $userId
                ? $product->likes()->where('user_id', $userId)->exists()
                : false;
            return $product;
        });

        return response()->json([
            'status'   => true,
            'products' => $products
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | Get Single Product
    |--------------------------------------------------------------------------
    */

public function show(Request $request, Product $product)
{
    $user = $request->user();

    \Log::info('SHOW PRODUCT AUTH CHECK', [
        'user' => $user?->id,
        'product' => $product->id,
    ]);

    $product->increment('views_count');

    $product->load([
        'user:id,name,avatar,city',
        'category:id,name,icon',
        'media' => function ($query) {
            $query->orderBy('order');
        },
    ]);

    $product->loadCount('likes');

    $product->is_liked = $user
        ? ProductLike::where('product_id', $product->id)
            ->where('user_id', $user->id)
            ->exists()
        : false;

    return response()->json([
        'status' => true,
        'product' => $product,
    ]);
}



    /*
    |--------------------------------------------------------------------------
    | Create Product
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',

            'description' => 'nullable|string',

            'price' => 'required|numeric|min:0',

            'condition' => [
                'required',
                Rule::in([
                    'New',
                    'Like_new',
                    'Good',
                    'Fair',
                    'Poor'
                ])
            ],

            'city' => 'required|string|max:100',

            'category_id' => [
                'required',
                'exists:categories,id'
            ],
        ]);

        $product = Product::create([
            'user_id'     => $request->user()->id,
            'category_id' => $request->category_id,
            'name'        => $request->name,
            'description' => $request->description,
            'price'       => $request->price,
            'condition'   => $request->condition,
            'city'        => $request->city,
            'status'      => 'available',
        ]);

        $product->load([
            'user:id,name,avatar,city',
            'category:id,name,icon',
            'media'
        ]);

        // New product — never liked yet
        $product->likes_count = 0;
        $product->is_liked    = false;

        return response()->json([
            'status'  => true,
            'message' => 'Product created successfully.',
            'product' => $product
        ], 201);
    }


    /*
    |--------------------------------------------------------------------------
    | Update Product
    |--------------------------------------------------------------------------
    */

    public function update(Request $request, Product $product)
    {
        /*
        |--------------------------------------------------------------------------
        | Check Ownership
        |--------------------------------------------------------------------------
        */

        if ($product->user_id !== $request->user()->id) {
            return response()->json([
                'status'  => false,
                'message' => 'You are not allowed to update this product.'
            ], 403);
        }

        /*
        |--------------------------------------------------------------------------
        | Validation
        |--------------------------------------------------------------------------
        */

        $validated = $request->validate([
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],

            'description' => [
                'sometimes',
                'nullable',
                'string',
            ],

            'price' => [
                'sometimes',
                'required',
                'numeric',
                'min:0',
            ],

            'condition' => [
                'sometimes',
                'required',
                Rule::in([
                    'new',
                    'like_new',
                    'good',
                    'fair',
                    'poor',
                ]),
            ],

            'city' => [
                'sometimes',
                'required',
                'string',
                'max:100',
            ],

            'category_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:categories,id',
            ],

            'status' => [
                'sometimes',
                'required',
                Rule::in([
                    'available',
                    'reserved',
                    'sold',
                ]),
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | Update Product
        |--------------------------------------------------------------------------
        */

        DB::transaction(function () use ($product, $validated) {
            $product->update($validated);
        });

        /*
        |--------------------------------------------------------------------------
        | Load Relations + Like Metadata
        |--------------------------------------------------------------------------
        */

        $product->load([
            'user:id,name,avatar,city',
            'category:id,name,icon',
            'media' => function ($query) {
                $query->orderBy('order');
            },
        ]);

        $product->loadCount('likes');

        $userId = $request->user()?->id;
        $product->is_liked = $userId
            ? $product->likes()->where('user_id', $userId)->exists()
            : false;

        /*
        |--------------------------------------------------------------------------
        | Response
        |--------------------------------------------------------------------------
        */

        return response()->json([
            'status'  => true,
            'message' => 'Product updated successfully.',
            'product' => $product,
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | Delete Product
    |--------------------------------------------------------------------------
    */

    public function destroy(Request $request, Product $product)
    {
        /*
        |--------------------------------------------------------------------------
        | Check Ownership
        |--------------------------------------------------------------------------
        */

        if ($product->user_id !== $request->user()->id) {
            return response()->json([
                'status'  => false,
                'message' => 'You are not allowed to delete this product.'
            ], 403);
        }

        /*
        |--------------------------------------------------------------------------
        | Delete Media Files
        |--------------------------------------------------------------------------
        */

        foreach ($product->media as $media) {
            Storage::disk('public')->delete($media->path);
        }

        /*
        |--------------------------------------------------------------------------
        | Delete Product
        |--------------------------------------------------------------------------
        */

        $product->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Product deleted successfully.'
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | My Products
    |--------------------------------------------------------------------------
    */

    public function myProducts(Request $request)
    {
        $userId = $request->user()->id;

        $products = Product::with([
            'category:id,name,icon',
            'media'
        ])
        ->withCount('likes')                     // ⬅ live likes_count
        ->where('user_id', $userId)
        ->latest()
        ->get();

        // Attach is_liked (usually true for own products if you like them,
        // but still let the frontend know the actual state)
        $products->transform(function ($product) use ($userId) {
            $product->is_liked = $product->likes()
                ->where('user_id', $userId)
                ->exists();
            return $product;
        });

        return response()->json([
            'status'   => true,
            'products' => $products
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | Toggle Like / Unlike
    |--------------------------------------------------------------------------
    */


public function toggleLike(Request $request, Product $product)
{
    $user = $request->user();

    \Log::info('TOGGLE LIKE HIT', [
        'user' => $user?->id,
        'product' => $product->id,
        'owner' => $product->user_id,
    ]);

    $result = DB::transaction(function () use ($product, $user) {

        $existing = ProductLike::where('user_id', $user->id)
            ->where('product_id', $product->id)
            ->first();

        if ($existing) {
            // Unlike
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

        $count = ProductLike::where(
            'product_id',
            $product->id
        )->count();

        return [
            'liked' => true,
            'likes_count' => $count,
        ];
    });

  
    if ($result['liked']) {

        $owner = $product->user;

        \Log::info('LIKE OWNER CHECK', [
            'owner_id' => $owner?->id,
            'liker_id' => $user->id,
        ]);

       
        if ($owner && $owner->id !== $user->id) {

            \Log::info('SENDING PRODUCT LIKE NOTIFICATION', [
                'owner_id' => $owner->id,
                'liker_id' => $user->id,
                'product_id' => $product->id,
            ]);

            $owner->notify(
                new ProductLikedNotification(
                    $user,
                    $product
                )
            );

            \Log::info('PRODUCT LIKE NOTIFICATION DISPATCHED');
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


    public function likedProducts(Request $request)
{
    $userId = $request->user()->id;

    $products = Product::whereHas('likes', function ($query) use ($userId) {
        $query->where('user_id', $userId);
    })
    ->with([
        'user:id,name,avatar,city',
        'category:id,name,icon',
        'media' => function ($query) {
            $query->orderBy('order');
        },
    ])
    ->withCount('likes')
    ->latest()
    ->get();

    $products->transform(function ($product) {
        $product->is_liked = true;
        return $product;
    });

    return response()->json([
        'status' => true,
        'products' => $products,
    ]);
}
}