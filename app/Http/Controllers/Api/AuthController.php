<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdminResource;
use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $loginInput = $request->input('username') ?? $request->input('email');
        $request->merge(['username' => $loginInput]);

        $request->validate([
            'username' => 'required',
            'password' => 'required',
        ]);

        $admin = Admin::where('username', $loginInput)
            ->orWhere('email', $loginInput)
            ->first();

        if (! $admin || ! Hash::check($request->password, $admin->password)) {
            return response()->json([
                'message' => 'Username atau password salah.',
            ], 401);
        }

        // Masa berlaku token (menit) diatur lewat SANCTUM_TOKEN_EXPIRATION; null = tidak kedaluwarsa.
        $minutes = config('sanctum.expiration');
        $expiresAt = $minutes ? now()->addMinutes((int) $minutes) : null;

        $token = $admin->createToken('admin-token', ['*'], $expiresAt)->plainTextToken;

        return response()->json([
            'message' => 'Login Berhasil!',
            'admin' => new AdminResource($admin),
            'token' => $token,
        ], 200);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Logout Berhasil!',
        ], 200);
    }

    public function gantiPassword(Request $request)
    {
        if ($request->has('oldPassword') && ! $request->has('password_lama')) {
            $request->merge(['password_lama' => $request->input('oldPassword')]);
        }
        if ($request->has('newPassword') && ! $request->has('password_baru')) {
            $request->merge(['password_baru' => $request->input('newPassword')]);
        }
        if ($request->has('newPassword_confirmation') && ! $request->has('password_baru_confirmation')) {
            $request->merge(['password_baru_confirmation' => $request->input('newPassword_confirmation')]);
        }
        if ($request->has('konfirmasi_password') && ! $request->has('password_baru_confirmation')) {
            $request->merge(['password_baru_confirmation' => $request->input('konfirmasi_password')]);
        }

        $passwordBaruRules = ['required', 'min:8'];
        if ($request->has('password_baru_confirmation')) {
            $passwordBaruRules[] = 'confirmed';
        }

        $request->validate([
            'password_lama' => 'required',
            'password_baru' => $passwordBaruRules,
        ]);

        if (! Hash::check($request->password_lama, $request->user()->password)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Password lama salah',
            ], 400);
        }

        $request->user()->update([
            'password' => Hash::make($request->password_baru),
        ]);

        $currentToken = $request->user()->currentAccessToken();
        $request->user()->tokens()
            ->when($currentToken, fn ($query) => $query->where('id', '!=', $currentToken->id))
            ->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Password berhasil diubah',
        ], 200);
    }
}
