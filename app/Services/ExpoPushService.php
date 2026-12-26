<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;

class ExpoPushService
{
    protected string $endpoint = 'https://exp.host/--/api/v2/push/send';

    public function sendToUser(User $user, array $data): array
    {
        $tokens = $user->devices()
            ->where('is_active', true)
            ->pluck('expo_push_token')
            ->filter()
            ->values();

        if ($tokens->isEmpty()) {
            return [
                'success' => false,
                'message' => 'No active devices found.',
            ];
        }

        $messages = $tokens->map(function ($token) use ($data) {
            return [
                'to' => $token,
                'title' => $data['title'] ?? 'Souma Market',
                'body' => $data['body'] ?? '',
                'sound' => 'default',
                'priority' => 'high',
                'channelId' => 'default',
                'data' => $data['data'] ?? [],
            ];
        });

        $results = [];

        foreach ($messages->chunk(100) as $chunk) {
            $response = Http::acceptJson()
                ->post($this->endpoint, $chunk->values()->all());

            $results[] = [
                'status' => $response->status(),
                'successful' => $response->successful(),
                'response' => $response->json(),
            ];
        }

        return [
            'success' => collect($results)->every(
                fn ($result) => $result['successful']
            ),
            'results' => $results,
        ];
    }
}