<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ProductMediaController;
use App\Http\Controllers\ProductLikeController;
Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

/////////////////// Auth routes 
Route::post('/register', [AuthController::class, 'register']);

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {

    Route::get('/user', [AuthController::class, 'user']);

    Route::post('/logout', [AuthController::class, 'logout']);

});

/////////////////////// Categories routes 

Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/categories/{category}', [CategoryController::class, 'show']);
Route::get("/category/{categoryName}/products", [CategoryController::class,'ProductsBycategory']);

Route::middleware('auth:sanctum')->group(function () {

    Route::post('/categories', [CategoryController::class, 'store']);

    Route::put('/categories/{category}', [CategoryController::class, 'update']);

    Route::delete('/categories/{category}', [CategoryController::class, 'destroy']);

});
/////////////////////// Products routes

Route::get('/products', [ProductController::class, 'index']);



Route::middleware('auth:sanctum')->group(function () {

    Route::post('/products', [ProductController::class, 'store']);

    Route::put('/products/{product}', [ProductController::class, 'update']);
     Route::get('/products/{product}', [ProductController::class, 'show']);
    Route::delete('/products/{product}', [ProductController::class, 'destroy']);
    Route::get('/my-liked-products', [ProductController::class, 'likedProducts']);

});

//////////////////////// Product Media routes

Route::middleware('auth:sanctum')->group(function () {

    Route::post(
        '/products/{product}/media',
        [ProductMediaController::class, 'store']
    );

    Route::delete(
        '/products/media/{media}',
        [ProductMediaController::class, 'destroy']
    );

    Route::put(
        '/products/{product}/media/reorder',
        [ProductMediaController::class, 'reorder']
    );

});

Route::get("/",function(){
    return response()->json([
        'status' => true,
        'message' => 'Welcome to the API'
    ]);
});


Route::middleware('auth:sanctum')->group(function () {

    Route::get('/my-products', [
        ProductController::class,
        'myProducts'
    ]);

});
Route::put("/UpdateProfile",[AuthController::class,'Update'])->middleware('auth:sanctum');   
Route::get("/categories/{category}" , [CategoryController::class,'ProductsBycategory']);
//////////////// Products reaction routes
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/products/{product}/like', [ProductController::class, 'toggleLike']);
});
