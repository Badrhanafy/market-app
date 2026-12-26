<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ProductMediaController;
use App\Http\Controllers\ProductLikeController;
use App\Http\Controllers\PublicProfileController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Api\Conversation\ConversationController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\Api\UserRatingController;
use App\Http\Controllers\UserReportController;
use App\Http\Controllers\Api\SliderController;
use App\Http\Controllers\Api\Admin\UserReportController as AdminUserReportController;
use App\Http\Controllers\Api\UserDeviceController;
/////////////////// Auth routes 
Route::post('/register', [AuthController::class, 'register']);
Route::post('/auth/google', [AuthController::class, 'googleLogin']);
Route::post('/login', [AuthController::class, 'login']);
// Admin User Reports
Route::middleware(['auth:sanctum', 'admin'])
    ->prefix('admin')
    ->group(function () {

        Route::get('/user-reports', [
            AdminUserReportController::class,
            'index'
        ]);

        Route::get('/user-reports/{userReport}', [
            AdminUserReportController::class,
            'show'
        ]);

        Route::patch('/user-reports/{userReport}', [
            AdminUserReportController::class,
            'update'
        ]);
    });
Route::middleware('auth:sanctum')->group(function () {
    
     Route::post('/user-reports', [
        UserReportController::class,
        'store'
    ]);
     Route::post('/users/{userId}/ratings', [
        UserRatingController::class,
        'store'
    ]);

 Route::get('/user', [AuthController::class, 'user']);

    Route::post('/logout', [AuthController::class, 'logout']);

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index']);

    Route::post(
        '/notifications/{id}/read',
        [NotificationController::class, 'markAsRead']
    );

    Route::post(
        '/notifications/read-all',
        [NotificationController::class, 'markAllAsRead']
    );

    Route::delete(
        '/notifications/{id}',
        [NotificationController::class, 'destroy']
    );

    ///////////// categories

    Route::post('/categories', [CategoryController::class, 'store']);

    Route::put('/categories/{category}', [CategoryController::class, 'update']);
   

    Route::delete('/categories/{category}', [CategoryController::class, 'destroy']);

    //// products

    Route::post('/products', [ProductController::class, 'store']);
Route::get('/products/nearby', [
    ProductController::class,
    'nearby'
]);
    Route::put('/products/{product}', [ProductController::class, 'update']);
     Route::get('/products/{product}', [ProductController::class, 'show']);
    Route::delete('/products/{product}', [ProductController::class, 'destroy']);
    Route::get('/my-liked-products', [ProductController::class, 'likedProducts']);


    ////// products media routes 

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
    /////// users products 

     Route::get('/my-products', [
        ProductController::class,
        'myProducts'
    ]);

    //////////////// Products reaction routes

     Route::post('/products/{product}/like', [ProductController::class, 'toggleLike']);
     

     //////////////// chat consept endpoints
     

    Route::apiResource('conversations', ConversationController::class)
        ->only([
            'index',
            'store',
            'show',
        ]);

    Route::get(
        'conversations/{conversation}/messages',
        [MessageController::class, 'index']
    );

    Route::post(
        'conversations/{conversation}/messages',
        [MessageController::class, 'store']
    );
     Route::post(
        '/conversations/{conversation}/messages/read',
        [MessageController::class, 'markAsRead']
    );

/////////////  user device routes 
// Push notification devices
Route::post('/devices/register', [
    UserDeviceController::class,
    'register'
]);

Route::delete('/devices/unregister', [
    UserDeviceController::class,
    'unregister'
]);

});
   
/////////////////////// Categories routes 

Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/categories/{category}', [CategoryController::class, 'show']);
Route::get("/category/{categoryName}/products", [CategoryController::class,'ProductsBycategory']);


/////////////////////// Products routes

Route::get('/products', [ProductController::class, 'index']);







Route::get("/",function(){
    return response()->json([
        'status' => true,
        'message' => 'Welcome to the API'
    ]);
});



Route::put("/UpdateProfile",[AuthController::class,'Update'])->middleware('auth:sanctum');   
Route::get("/categories/{category}" , [CategoryController::class,'ProductsBycategory']);


Route::get('/users/{user}/public-profile', [
    PublicProfileController::class,
    'show'
]);
 Route::get('/categories/{categoryName}', [CategoryController::class, 'show']);


 Route::get('/sliders', [SliderController::class, 'index']);

// Admin sliders
Route::middleware('auth:sanctum')->prefix('admin')->group(function () {
    Route::get('/sliders', [SliderController::class, 'adminIndex']);
    Route::post('/sliders', [SliderController::class, 'store']);
    Route::post('/sliders/{slider}', [SliderController::class, 'update']);
    Route::delete('/sliders/{slider}', [SliderController::class, 'destroy']);
});

