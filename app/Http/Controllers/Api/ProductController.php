<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Product;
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
        $products = Product::with([
            'user:id,name,avatar,city',
            'category:id,name,icon',
            'media'
        ])
        ->latest()
        ->paginate(20);

        return response()->json([
            'status' => true,
            'products' => $products
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | Get Single Product
    |--------------------------------------------------------------------------
    */

    public function show(Product $product)
    {
        // Increase views
        $product->increment('views_count');

        $product->load([
            'user:id,name,avatar,city',
            'category:id,name,icon',
            'media'
        ]);

        return response()->json([
            'status' => true,
            'product' => $product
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
                'new',
                'like_new',
                'good',
                'fair',
                'poor'
            ])
        ],

        'city' => 'required|string|max:100',

        'category_id' => [
            'required',
            'exists:categories,id'
        ],
    ]);

    $product = Product::create([
        'user_id' => $request->user()->id,

        'category_id' => $request->category_id,

        'name' => $request->name,

        'description' => $request->description,

        'price' => $request->price,

        'condition' => $request->condition,

        'city' => $request->city,

        'status' => 'available',
    ]);

    $product->load([
        'user:id,name,avatar,city',
        'category:id,name,icon',
        'media'
    ]);

    return response()->json([
        'status' => true,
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
            'status' => false,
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
    | Load Relations
    |--------------------------------------------------------------------------
    */

    $product->load([
        'user:id,name,avatar,city',

        'category:id,name,icon',

        'media' => function ($query) {
            $query->orderBy('order');
        },
    ]);


    /*
    |--------------------------------------------------------------------------
    | Response
    |--------------------------------------------------------------------------
    */

    return response()->json([

        'status' => true,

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
                'status' => false,
                'message' => 'You are not allowed to delete this product.'
            ], 403);
        }


        /*
        |--------------------------------------------------------------------------
        | Delete Media Files
        |--------------------------------------------------------------------------
        */

        foreach ($product->media as $media) {

            Storage::disk('public')->delete(
                $media->path
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Delete Product
        |--------------------------------------------------------------------------
        */

        $product->delete();


        return response()->json([

            'status' => true,

            'message' => 'Product deleted successfully.'

        ]);
    }
    public function myProducts(Request $request)
{
    $products = Product::with([
        'category:id,name,icon',
        'media'
    ])
    ->where('user_id', $request->user()->id)
    ->latest()
    ->get();

    return response()->json([
        'status' => true,
        'products' => $products
    ]);
}

}