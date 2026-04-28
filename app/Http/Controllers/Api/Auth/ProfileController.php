<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\UpdateProfileRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'user' => $user->only(['id', 'name', 'email', 'role', 'email_verified_at', 'created_at']),
            'subscription' => $user->subscribed() ? [
                'status' => $user->subscription()->stripe_status,
                'plan_slug' => optional($user->activePlan())->slug,
                'trial_ends_at' => $user->trial_ends_at,
                'ends_at' => $user->subscription()->ends_at,
            ] : null,
        ]);
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();

        if (isset($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        }
        unset($data['current_password']);

        $user->update($data);

        return response()->json(['user' => $user->only(['id', 'name', 'email', 'role'])]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->tokens()->delete();
        $user->delete();

        return response()->json(['message' => 'Account deleted.']);
    }
}
