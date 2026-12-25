<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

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
    $validated = $request->validate([
        'name' => 'required|string|max:100|unique:categories,name',
        'icon' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
    ]);

    if ($request->hasFile('icon')) {
        $validated['icon'] = $request->file('icon')
            ->store('categories', 'public');
    }

    $category = Category::create([
        'name' => $validated['name'],
        'icon' => $validated['icon'] ?? null,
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
         $categorydata = Category::where("name",$category);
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
    $validated = $request->validate([
        'name' => 'required|string|max:100|unique:categories,name,' . $category->id,
        'icon' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
    ]);

    if ($request->hasFile('icon')) {

        // Delete old image if it exists
        if (
            $category->icon &&
            Storage::disk('public')->exists($category->icon)
        ) {
            Storage::disk('public')->delete($category->icon);
        }

        // Upload new image
        $validated['icon'] = $request->file('icon')
            ->store('categories', 'public');
    }

    $category->update([
        'name' => $validated['name'],
        'icon' => $validated['icon'] ?? $category->icon,
    ]);

    return response()->json([
        'status' => true,
        'message' => 'Category updated successfully.',
        'category' => $category->fresh(),
    ]);
}


    /*
    |--------------------------------------------------------------------------
    | Delete Category
    |--------------------------------------------------------------------------
    */

public function destroy(Category $category)
{
    if ($category->products()->exists()) {
        return response()->json([
            'status' => false,
            'message' => 'Cannot delete a category that contains products.',
        ], 409);
    }

    if ($category->icon &&
        Storage::disk('public')->exists($category->icon)) {
        Storage::disk('public')->delete($category->icon);
    }

    $category->delete();

    return response()->json([
        'status' => true,
        'message' => 'Category deleted successfully.',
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