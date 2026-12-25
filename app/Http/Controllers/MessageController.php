<?php

namespace App\Http\Controllers;

use App\Events\MessageSent;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Product;
use Illuminate\Http\Request;

use Illuminate\Support\Carbon;

class MessageController extends Controller
{
/**
 * Get messages
 */
public function index(
    Request $request,
    Conversation $conversation
) {
    $user = $request->user();

    /*
    |--------------------------------------------------------------------------
    | Security
    |--------------------------------------------------------------------------
    */

    if (
        (int) $conversation->buyer_id !== (int) $user->id &&
        (int) $conversation->seller_id !== (int) $user->id
    ) {
        return response()->json([
            'status' => false,
            'message' => 'Unauthorized.',
        ], 403);
    }

    /*
    |--------------------------------------------------------------------------
    | Messages
    |--------------------------------------------------------------------------
    */

    $messages = $conversation
        ->messages()
        ->with([
            'sender:id,name,avatar',
            'product:id,name,price',
            'product.media',
        ])
        ->oldest()
        ->get();

    /*
    |--------------------------------------------------------------------------
    | Add audio URL
    |--------------------------------------------------------------------------
    */

    $messages->transform(function ($message) {

        $message->audio_url = $message->audio_path
            ? url('storage/' . $message->audio_path)
            : null;

        return $message;
    });

    /*
    |--------------------------------------------------------------------------
    | Response
    |--------------------------------------------------------------------------
    */

    return response()->json([
        'status' => true,
        'messages' => $messages,
    ]);
}


/**
 * Send message
 */
public function store(
    Request $request,
    Conversation $conversation
) {
    $user = $request->user();

    /*
    |--------------------------------------------------------------------------
    | DEBUG
    |--------------------------------------------------------------------------
    */

    \Log::info('CHAT SEND AUTH USER', [
        'user_id' => $user?->id,
        'user_name' => $user?->name,
        'conversation_id' => $conversation->id,
        'buyer_id' => $conversation->buyer_id,
        'seller_id' => $conversation->seller_id,
    ]);

    /*
    |--------------------------------------------------------------------------
    | Security
    |--------------------------------------------------------------------------
    */

    if (
        (int) $conversation->buyer_id !== (int) $user->id &&
        (int) $conversation->seller_id !== (int) $user->id
    ) {
        return response()->json([
            'status' => false,
            'message' => 'Unauthorized.',
        ], 403);
    }

    /*
    |--------------------------------------------------------------------------
    | Validate
    |--------------------------------------------------------------------------
    */

    $validated = $request->validate([
        'message' => [
            'nullable',
            'string',
            'max:5000',
        ],

        'product_id' => [
            'nullable',
            'integer',
            'exists:products,id',
        ],
'audio' => [
    'nullable',
    'file',
    'max:51200',
],

        'audio_duration' => [
            'nullable',
            'integer',
            'min:1',
            'max:3600',
        ],
    ]);
    $audioFile = $request->file('audio');

if ($audioFile) {
    $extension = strtolower(
        $audioFile->getClientOriginalExtension()
    );

    $allowedExtensions = [
        'm4a',
        'mp3',
        'wav',
        'ogg',
        'webm',
    ];

    if (!in_array($extension, $allowedExtensions, true)) {
        return response()->json([
            'status' => false,
            'message' => 'Unsupported audio format.',
            'extension' => $extension,
            'mime' => $audioFile->getMimeType(),
            'client_mime' => $audioFile->getClientMimeType(),
        ], 422);
    }
}

    /*
    |--------------------------------------------------------------------------
    | Message / Audio check
    |--------------------------------------------------------------------------
    */

    $text = isset($validated['message'])
        ? trim($validated['message'])
        : null;

    $hasText = $text !== null && $text !== '';
    $hasAudio = $request->hasFile('audio');

    if (!$hasText && !$hasAudio) {
        return response()->json([
            'status' => false,
            'message' => 'Message or audio is required.',
        ], 422);
    }

    /*
    |--------------------------------------------------------------------------
    | Product
    |--------------------------------------------------------------------------
    */

    $productId = $validated['product_id'] ?? null;

    \Log::info('CHAT MESSAGE PRODUCT', [
        'request_product_id' => $request->input('product_id'),
        'validated_product_id' => $productId,
    ]);

    /*
    |--------------------------------------------------------------------------
    | Audio
    |--------------------------------------------------------------------------
    */

    $audioPath = null;

    if ($hasAudio) {
        $audioPath = $request->file('audio')->store(
            'messages/audio',
            'public'
        );

        \Log::info('CHAT AUDIO STORED', [
            'audio_path' => $audioPath,
            'audio_duration' => $validated['audio_duration'] ?? null,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Create message
    |--------------------------------------------------------------------------
    */

    $message = $conversation->messages()->create([
        'sender_id' => $user->id,

        'message' => $hasText
            ? $text
            : null,

        'audio_path' => $audioPath,

        'audio_duration' => $validated['audio_duration'] ?? null,

        'product_id' => $productId,

        'read_at' => null,
    ]);

    /*
    |--------------------------------------------------------------------------
    | Load complete message
    |--------------------------------------------------------------------------
    */

    $message->load([
        'sender:id,name,avatar',
        'product:id,name,price',
        'product.media',
    ]);

    /*
    |--------------------------------------------------------------------------
    | Audio URL
    |--------------------------------------------------------------------------
    */

   

    \Log::info('CHAT MESSAGE CREATED', [
        'message_id' => $message->id,
        'product_id' => $message->product_id,
        'product' => $message->product?->id,
        'audio_path' => $message->audio_path,
        'audio_duration' => $message->audio_duration,
    ]);

    /*
    |--------------------------------------------------------------------------
    | Update conversation
    |--------------------------------------------------------------------------
    */

    $conversation->touch();

    /*
    |--------------------------------------------------------------------------
    | Broadcast
    |--------------------------------------------------------------------------
    */

    broadcast(
        new MessageSent($message)
    )->toOthers();

    /*
    |--------------------------------------------------------------------------
    | Response
    |--------------------------------------------------------------------------
    */
$message->audio_url = $message->audio_path
    ? url('storage/' . $message->audio_path)
    : null;
    return response()->json([
        'status' => true,
        'message' => 'Message sent.',
        'data' => $message,
    ], 201);
}
    public function markAsRead(
    Request $request,
    Conversation $conversation
) {
    $user = $request->user();

    /*
     * Make sure the authenticated user
     * belongs to this conversation.
     */
    if (
        (int) $conversation->buyer_id !== (int) $user->id &&
        (int) $conversation->seller_id !== (int) $user->id
    ) {
        return response()->json([
            'message' => 'Unauthorized conversation access.',
        ], 403);
    }

    $readAt = now();

    /*
     * Mark all unread messages in this
     * conversation as read.
     */
    $updated = $conversation->messages()
        ->whereNull('read_at')
        ->update([
            'read_at' => $readAt,
            'updated_at' => $readAt,
        ]);

    return response()->json([
        'message' => 'Messages marked as read.',
        'conversation_id' => $conversation->id,
        'read_at' => $readAt,
        'updated_count' => $updated,
    ]);
}
}