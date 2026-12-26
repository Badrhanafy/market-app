<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Notifications\ProductLikedNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Product;
use App\Models\ProductLike;
use Illuminate\Support\Facades\Log;
use App\Models\Category;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use App\Services\ExpoPushService;
use Throwable;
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
            'latitude' => [
    'nullable',
    'numeric',
    'between:-90,90',
],

'longitude' => [
    'nullable',
    'numeric',
    'between:-180,180',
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
            'latitude'  => $request->latitude,
            'longitude' => $request->longitude,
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
            'latitude' => [
    'sometimes',
    'nullable',
    'numeric',
    'between:-90,90',
],

'longitude' => [
    'sometimes',
    'nullable',
    'numeric',
    'between:-180,180',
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



public function toggleLike(
    Request $request,
    Product $product,
    ExpoPushService $expoPushService
) {
    $user = $request->user();

    // Prevent unauthenticated or invalid requests
    if (!$user) {
        return response()->json([
            'status' => false,
            'message' => 'Unauthenticated.',
        ], 401);
    }

    try {
        /*
        |--------------------------------------------------------------------------
        | Toggle Like / Unlike
        |--------------------------------------------------------------------------
        */

        $result = DB::transaction(function () use ($product, $user) {

            // Lock product row to serialize simultaneous like requests
            $lockedProduct = Product::whereKey($product->id)
                ->lockForUpdate()
                ->firstOrFail();

            $existingLike = ProductLike::where('user_id', $user->id)
                ->where('product_id', $lockedProduct->id)
                ->first();

            if ($existingLike) {
                // Unlike
                $existingLike->delete();

                return [
                    'liked' => false,
                    'likes_count' => ProductLike::where(
                        'product_id',
                        $lockedProduct->id
                    )->count(),
                ];
            }

            // New Like
            ProductLike::create([
                'user_id' => $user->id,
                'product_id' => $lockedProduct->id,
            ]);

            return [
                'liked' => true,
                'likes_count' => ProductLike::where(
                    'product_id',
                    $lockedProduct->id
                )->count(),
            ];
        }, 3);

        /*
        |--------------------------------------------------------------------------
        | Send Notifications Only For New Likes
        |--------------------------------------------------------------------------
        */

        if ($result['liked'] && $product->user_id !== $user->id) {

            $owner = $product->user;

            if ($owner) {

                // Database notification + Reverb broadcast
                try {
                    $owner->notify(
                        new ProductLikedNotification(
                            $user,
                            $product
                        )
                    );

                    Log::info('PRODUCT LIKE NOTIFICATION CREATED', [
                        'owner_id' => $owner->id,
                        'liker_id' => $user->id,
                        'product_id' => $product->id,
                    ]);

                } catch (Throwable $e) {

                    Log::error('PRODUCT LIKE NOTIFICATION FAILED', [
                        'error' => $e->getMessage(),
                        'owner_id' => $owner->id,
                        'product_id' => $product->id,
                    ]);
                }

                // Expo Push Notification
                try {
                    $pushResult = $expoPushService->sendToUser(
                        $owner,
                        [
                            'title' => 'New Like ❤️',
                            'body' => $user->name .
                                ' liked your product: ' . $product->name,

                            'data' => [
                                'type' => 'product_liked',
                                'product_id' => $product->id,
                                'liker_id' => $user->id,
                                'screen' => 'ProductDetails',
                            ],
                        ]
                    );

                    Log::info('PRODUCT LIKE PUSH RESULT', [
                        'owner_id' => $owner->id,
                        'product_id' => $product->id,
                        'result' => $pushResult,
                    ]);

                } catch (Throwable $e) {

                    Log::error('PRODUCT LIKE PUSH FAILED', [
                        'error' => $e->getMessage(),
                        'owner_id' => $owner->id,
                        'product_id' => $product->id,
                    ]);
                }
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Response
        |--------------------------------------------------------------------------
        */

        return response()->json([
            'status' => true,
            'success' => true,
            'liked' => $result['liked'],
            'likes_count' => $result['likes_count'],
            'message' => $result['liked']
                ? 'Product liked successfully.'
                : 'Product unliked successfully.',
        ]);

    } catch (Throwable $e) {

        Log::error('TOGGLE LIKE ERROR', [
            'error' => $e->getMessage(),
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);

        return response()->json([
            'status' => false,
            'message' => 'Unable to update product like.',
        ], 500);
    }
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

//////////////////  nearby  endpoint 

public function nearby(Request $request)
{
    $validated = $request->validate([
        'latitude' => [
            'required',
            'numeric',
            'between:-90,90',
        ],
        'longitude' => [
            'required',
            'numeric',
            'between:-180,180',
        ],
        'radius' => [
            'nullable',
            'numeric',
            'min:1',
            'max:100',
        ],
    ]);

    $latitude = (float) $validated['latitude'];
    $longitude = (float) $validated['longitude'];
    $radius = (float) ($validated['radius'] ?? 20);

  $products = Product::query()
    ->select('products.*')
    ->selectRaw(
        '(6371 * acos(
            LEAST(1, GREATEST(-1,
                cos(radians(?))
                * cos(radians(latitude))
                * cos(radians(longitude) - radians(?))
                + sin(radians(?))
                * sin(radians(latitude))
            ))
        )) AS distance',
        [
            $latitude,
            $longitude,
            $latitude,
        ]
    )
    ->whereNotNull('latitude')
    ->whereNotNull('longitude')
    ->where('status', 'available')
    ->with([
        'user:id,name,avatar,city',
        'category:id,name,icon',
        'media' => function ($query) {
            $query->orderBy('order');
        },
    ])
    ->having('distance', '<=', $radius)
    ->orderBy('distance')
    ->paginate(20);

    return response()->json([
        'status' => true,
        'radius' => $radius,
        'products' => $products,
    ]);
}
}