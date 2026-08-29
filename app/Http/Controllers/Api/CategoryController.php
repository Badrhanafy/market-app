<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Get All Categories
    |--------------------------------------------------------------------------
    */

    public function index()
    {
        $categories = Category::latest()->get();

        return response()->json([
            'status' => true,
            'categories' => $categories
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Create Category
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100|unique:categories,name',
            'icon' => 'nullable|string'
        ]);

        $category = Category::create([
            'name' => $request->name,
            'icon' => $request->icon
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Category created successfully.',
            'category' => $category
        ], 201);
    }

    /*
    |--------------------------------------------------------------------------
    | Get Single Category
    |--------------------------------------------------------------------------
    */

    public function show(Category $category)
    {
        return response()->json([
            'status' => true,
            'category' => $category
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Update Category
    |--------------------------------------------------------------------------
    */

    public function update(Request $request, Category $category)
    {
        $request->validate([
            'name' => 'required|string|max:100|unique:categories,name,' . $category->id,
            'icon' => 'nullable|string'
        ]);

        $category->update([
            'name' => $request->name,
            'icon' => $request->icon
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Category updated successfully.',
            'category' => $category
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Delete Category
    |--------------------------------------------------------------------------
    */

    public function destroy(Category $category)
    {
        $category->delete();

        return response()->json([
            'status' => true,
            'message' => 'Category deleted successfully.'
        ]);
    }
    public function ProductsBycategory($CategoryName){
        $products = Category::where("name",$CategoryName) ->with([
        'products.media',
    ])->first();
        if (!$products) {
            return response()->json([
                "message" => " No categories  found by this name ",
            ]);
        }
         return response()->json([
                "message "=> "products were catched ",
                "products"=>$products
            ]);
    }
}