<?php

namespace App\Events;

use App\Models\Message;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageSent implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Message $message
    ) {
        $this->message->loadMissing(
            'sender:id,name,avatar'
        );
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
        return [
            'message' => [
                'id' => $this->message->id,

                'conversation_id' =>
                    $this->message->conversation_id,

                'sender_id' =>
                    $this->message->sender_id,

                // IMPORTANT: DB column = message
                'message' =>
                    $this->message->message,

                'read_at' =>
                    $this->message->read_at,

                'created_at' =>
                    $this->message->created_at,

                'sender' => [
                    'id' =>
                        $this->message->sender->id,

                    'name' =>
                        $this->message->sender->name,

                    'avatar' =>
                        $this->message->sender->avatar,
                ],
            ],
        ];
    }
}