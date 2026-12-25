<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserRating;
use Illuminate\Http\Request;

class UserRatingController extends Controller
{
    /**
     * Add or update a seller rating.
     */
    public function store(Request $request, $userId)
    {
        $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'review' => ['nullable', 'string', 'max:1000'],
        ]);

        $seller = User::find($userId);

        if (!$seller) {
            return response()->json([
                'message' => 'Seller not found.',
            ], 404);
        }

        $raterId = $request->user()->id;

        if ((int) $raterId === (int) $seller->id) {
            return response()->json([
                'message' => 'You cannot rate your own profile.',
            ], 422);
        }

        $rating = UserRating::updateOrCreate(
            [
                'rater_id' => $raterId,
                'rated_user_id' => $seller->id,
            ],
            [
                'rating' => $request->rating,
                'review' => $request->review,
            ]
        );

        $seller->loadAvg('receivedRatings', 'rating');
        $seller->loadCount('receivedRatings');

        return response()->json([
            'message' => 'Your rating has been saved successfully.',
            'rating' => $rating,
            'average_rating' => round(
                (float) $seller->received_ratings_avg_rating,
                1
            ),
            'ratings_count' => $seller->received_ratings_count,
        ]);
    }

    /**
     * Get seller ratings.
     */
    public function index($userId)
    {
        $seller = User::find($userId);

        if (!$seller) {
            return response()->json([
                'message' => 'Seller not found.',
            ], 404);
        }

        $ratings = UserRating::with([
            'rater:id,name,avatar',
        ])
            ->where('rated_user_id', $seller->id)
            ->latest()
            ->paginate(10);

        return response()->json($ratings);
    }
}