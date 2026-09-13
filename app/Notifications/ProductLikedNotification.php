<?php

namespace App\Notifications;

use App\Models\Product;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class ProductLikedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public User $liker,
        public Product $product
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

private function notificationData(): array
{
    $media = $this->product->media()
        ->where('type', 'image')
        ->orderBy('order')
        ->first();

    return [
        'type' => 'product_liked',

        'title' => 'New Like',

        'message' => $this->liker->name . ' liked your product',

        'user' => [
            'id' => $this->liker->id,
            'name' => $this->liker->name,
            'email' => $this->liker->email,
            'phone' => $this->liker->phone,
            'city' => $this->liker->city,
            'avatar' => $this->liker->avatar ?? null,
        ],

        'product' => [
            'id' => $this->product->id,
            'name' => $this->product->name,
            'price' => $this->product->price,
            'city' => $this->product->city,
            'image' => $media?->path,
        ],

        'product_id' => $this->product->id,
        'user_id' => $this->liker->id,
    ];
}

    public function toDatabase(object $notifiable): array
    {
        return $this->notificationData();
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage(
            $this->notificationData()
        );
    }
}