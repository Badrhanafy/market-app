<?php

namespace App\Events;

use App\Models\Message;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageSent implements ShouldBroadcastNow
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Message $message
    ) {
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel(
                'conversation.' . $this->message->conversation_id
            ),
        ];
    }

    public function broadcastAs(): string
    {
        return 'message.sent';
    }

    public function broadcastWith(): array
    {
        $message = $this->message->load([
            'sender:id,name,avatar',
            'product:id,name,price',
            'product.media',
        ]);

        return [
            'message' => [
                'id' => $message->id,

                'conversation_id' =>
                    $message->conversation_id,

                'sender_id' =>
                    $message->sender_id,

                /*
                |--------------------------------------------------------------------------
                | Text
                |--------------------------------------------------------------------------
                */

                'message' =>
                    $message->message,

                /*
                |--------------------------------------------------------------------------
                | Audio
                |--------------------------------------------------------------------------
                */

                'audio_path' => $message->audio_path
                    ? '/storage/' . $message->audio_path
                    : null,

                'audio_url' => $message->audio_path
                    ? url('storage/' . $message->audio_path)
                    : null,

                'audio_duration' =>
                    $message->audio_duration,

                /*
                |--------------------------------------------------------------------------
                | Product
                |--------------------------------------------------------------------------
                */

                'product_id' =>
                    $message->product_id,

                /*
                |--------------------------------------------------------------------------
                | Read
                |--------------------------------------------------------------------------
                */

                'read_at' =>
                    $message->read_at,

                'created_at' =>
                    $message->created_at,

                'updated_at' =>
                    $message->updated_at,

                /*
                |--------------------------------------------------------------------------
                | Sender
                |--------------------------------------------------------------------------
                */

                'sender' => $message->sender
                    ? [
                        'id' => $message->sender->id,
                        'name' => $message->sender->name,
                        'avatar' => $message->sender->avatar,
                    ]
                    : null,

                /*
                |--------------------------------------------------------------------------
                | Product
                |--------------------------------------------------------------------------
                */

                'product' => $message->product
                    ? [
                        'id' =>
                            $message->product->id,

                        'name' =>
                            $message->product->name,

                        'price' =>
                            $message->product->price,

                        'media' =>
                            $message->product->media
                                ->map(
                                    function ($media) {
                                        return [
                                            'id' =>
                                                $media->id,

                                            'path' =>
                                                $media->path,

                                            'type' =>
                                                $media->type,

                                            'order' =>
                                                $media->order,
                                        ];
                                    }
                                )
                                ->values()
                                ->all(),
                    ]
                    : null,
            ],
        ];
    }
}