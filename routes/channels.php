<?php

use Illuminate\Support\Facades\Broadcast;
use App\Models\Conversation;
Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});
Broadcast::channel(
    'conversation.{conversationId}',
    function ($user, $conversationId) {

        $conversation = Conversation::find(
            $conversationId
        );

        if (!$conversation) {
            return false;
        }

        return (int) $conversation->buyer_id ===
            (int) $user->id

            ||

            (int) $conversation->seller_id ===
            (int) $user->id;
    }
);