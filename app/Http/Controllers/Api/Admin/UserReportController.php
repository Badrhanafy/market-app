<?php
namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\UserReport;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserReportController extends Controller
{
    // GET /api/admin/user-reports
    public function index(Request $request)
    {
        $query = UserReport::with([
            'reporter:id,name,email,avatar',
            'reportedUser:id,name,email,avatar,is_verified',
            'reviewer:id,name',
        ])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('reason')) {
            $query->where('reason', $request->reason);
        }

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->whereHas('reporter', function ($userQuery) use ($search) {
                    $userQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                })
                ->orWhereHas('reportedUser', function ($userQuery) use ($search) {
                    $userQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            });
        }

        return response()->json([
            'success' => true,
            'reports' => $query->paginate(15),
            'statistics' => [
                'total' => UserReport::count(),
                'pending' => UserReport::where('status', 'pending')->count(),
                'reviewing' => UserReport::where('status', 'reviewing')->count(),
                'resolved' => UserReport::where('status', 'resolved')->count(),
                'rejected' => UserReport::where('status', 'rejected')->count(),
            ],
        ]);
    }

    // GET /api/admin/user-reports/{userReport}
    public function show(UserReport $userReport)
    {
        $userReport->load([
            'reporter:id,name,email,phone,avatar,city',
            'reportedUser:id,name,email,phone,avatar,city,is_verified',
            'reviewer:id,name',
        ]);

        return response()->json([
            'success' => true,
            'report' => $userReport,
        ]);
    }

    // PATCH /api/admin/user-reports/{userReport}
    public function update(Request $request, UserReport $userReport)
    {
        $validated = $request->validate([
            'status' => [
                'required',
                Rule::in([
                    'pending',
                    'reviewing',
                    'resolved',
                    'rejected',
                ]),
            ],
            'admin_note' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        $userReport->status = $validated['status'];
        $userReport->admin_note = $validated['admin_note'] ?? null;
        $userReport->reviewed_by = $request->user()->id;
        $userReport->reviewed_at = now();

        $userReport->save();

        $userReport->load([
            'reporter:id,name,email',
            'reportedUser:id,name,email',
            'reviewer:id,name',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Report updated successfully.',
            'report' => $userReport,
        ]);
    }
}
