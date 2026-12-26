<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\UserDevice;
use Illuminate\Http\Request;

class UserDeviceController extends Controller
{
    // Register or update device
    public function register(Request $request)
    {
        $validated = $request->validate([
            'expo_push_token' => ['required', 'string', 'max:255'],
            'platform' => ['required', 'in:android,ios'],
            'device_name' => ['nullable', 'string', 'max:255'],
        ]);

        $device = UserDevice::updateOrCreate(
            [
                'expo_push_token' => $validated['expo_push_token'],
            ],
            [
                'user_id' => $request->user()->id,
                'platform' => $validated['platform'],
                'device_name' => $validated['device_name'] ?? null,
                'is_active' => true,
                'last_seen_at' => now(),
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Device registered successfully.',
            'device' => $device,
        ]);
    }

    // Unregister device
    public function unregister(Request $request)
    {
        $validated = $request->validate([
            'expo_push_token' => ['required', 'string', 'max:255'],
        ]);

        UserDevice::where('user_id', $request->user()->id)
            ->where('expo_push_token', $validated['expo_push_token'])
            ->delete();

        return response()->json([
            'success' => true,
            'message' => 'Device unregistered successfully.',
        ]);
    }
}
