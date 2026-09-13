<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Get Notifications
    |--------------------------------------------------------------------------
    */

 public function index(Request $request)
{
    $notifications = $request->user()
        ->notifications()
        ->latest()
        ->paginate(20);

    $notifications->getCollection()->transform(function ($notification) {

        $data = $notification->data;

        if (
            isset($data['type']) &&
            $data['type'] === 'product_liked' &&
            isset($data['product_id'])
        ) {
            $product = \App\Models\Product::with([
                'media' => function ($query) {
                    $query
                        ->where('type', 'image')
                        ->orderBy('order');
                }
            ])->find($data['product_id']);

            if ($product) {

                $firstImage = $product->media->first();

                $data['product']['image'] =
                    $firstImage?->path;

                $notification->data = $data;
            }
        }

        return $notification;
    });

    return response()->json([
        'status' => true,
        'notifications' => $notifications,
        'unread_count' => $request->user()
            ->unreadNotifications()
            ->count(),
    ]);
}


    /*
    |--------------------------------------------------------------------------
    | Mark One Notification As Read
    |--------------------------------------------------------------------------
    */

    public function markAsRead(Request $request, string $id)
    {
        $notification = $request->user()
            ->notifications()
            ->where('id', $id)
            ->first();

        if (!$notification) {
            return response()->json([
                'status' => false,
                'message' => 'Notification not found.',
            ], 404);
        }

        $notification->markAsRead();

        return response()->json([
            'status' => true,
            'message' => 'Notification marked as read.',
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | Mark All Notifications As Read
    |--------------------------------------------------------------------------
    */

    public function markAllAsRead(Request $request)
    {
        $request->user()
            ->unreadNotifications()
            ->update([
                'read_at' => now(),
            ]);

        return response()->json([
            'status' => true,
            'message' => 'All notifications marked as read.',
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | Delete One Notification
    |--------------------------------------------------------------------------
    */

    public function destroy(Request $request, string $id)
    {
        $notification = $request->user()
            ->notifications()
            ->where('id', $id)
            ->first();

        if (!$notification) {
            return response()->json([
                'status' => false,
                'message' => 'Notification not found.',
            ], 404);
        }

        $notification->delete();

        return response()->json([
            'status' => true,
            'message' => 'Notification deleted.',
        ]);
    }
}