<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserReport;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserReportController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'reported_user_id' => [
                'required',
                'integer',
                'exists:users,id',
            ],

            'reason' => [
                'required',
                Rule::in([
                    'scam',
                    'fake_identity',
                    'harassment',
                    'inappropriate_behavior',
                    'spam',
                    'suspicious_account',
                    'other',
                ]),
            ],

            'description' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        $reporter = $request->user();

        if ((int) $reporter->id === (int) $validated['reported_user_id']) {
            return response()->json([
                'message' => 'You cannot report your own account.',
            ], 422);
        }

        $reportedUser = User::findOrFail(
            $validated['reported_user_id']
        );

        $existingReport = UserReport::where(
            'reporter_id',
            $reporter->id
        )
        ->where(
            'reported_user_id',
            $reportedUser->id
        )
        ->where('status', 'pending')
        ->first();

        if ($existingReport) {
            return response()->json([
                'message' => 'You already have a pending report for this user.',
            ], 409);
        }

        $report = UserReport::create([
            'reporter_id' => $reporter->id,
            'reported_user_id' => $reportedUser->id,
            'reason' => $validated['reason'],
            'description' => $validated['description'] ?? null,
        ]);

        return response()->json([
            'message' => 'Your report has been submitted successfully.',
            'data' => [
                'id' => $report->id,
                'status' => $report->status,
                'reason' => $report->reason,
                'created_at' => $report->created_at,
            ],
        ], 201);
    }
}
