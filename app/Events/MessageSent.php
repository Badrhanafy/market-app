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
        //
    }

    /**
     * Channel where the message will be broadcast.
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel(
                'conversation.' . $this->message->conversation_id
            ),
        ];
    }

    /**
     * Event name received by the frontend.
     */
    public function broadcastAs(): string
    {
        return 'message.sent';
    }

    /**
     * Data sent to the frontend.
     */
    public function broadcastWith(): array
    {
        return [
            'id' => $this->message->id,

            'conversation_id' => $this->message->conversation_id,

            'sender_id' => $this->message->sender_id,

            'message' => $this->message->message,

            'read_at' => $this->message->read_at,

            'created_at' => $this->message->created_at?->toISOString(),

            'sender' => $this->message->sender
                ? [
                    'id' => $this->message->sender->id,
                    'name' => $this->message->sender->name,
                ]
                : null,
        ];
    }
}