<?php

namespace App\Http\Controllers;
use App\Models\User;
use Illuminate\Http\Request;

class PublicProfileController extends Controller
{
    public function show(User $user){
        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
            'email' => $user->show_email ? $user->email : null,
            'phone' => $user->show_phone ? $user->phone : null,
            'city' => $user->city,
            'is_verified' => (bool) $user->is_verified,
        ]
    ]);
    }
}