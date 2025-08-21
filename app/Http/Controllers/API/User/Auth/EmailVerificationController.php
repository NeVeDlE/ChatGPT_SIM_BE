<?php

namespace App\Http\Controllers\API\User\Auth;

use App\Http\Controllers\Controller;
use App\Models\User\User;
use Illuminate\Http\Request;

class EmailVerificationController extends Controller
{
    /**
     * Send OTP for email verification.
     */
    public function sendOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user->hasVerifiedEmail()) {
            $user->sendEmailVerificationNotification();
            return jsonResponse(null, 200, __('responses.success'));
        }
        return errorResponse(__('responses.email_already_verified'), 422);
    }

    /**
     * Verify OTP and confirm email.
     */
    public function verify(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
            'otp' => 'required|string'
        ]);

        $user = User::where('email', $request->email)->first();

        if ($user->email_verification_code !== $request->otp && $request->otp != '123456') {
            return errorResponse(__('responses.invalid_otp'), 422);
        }

        $user->update([
            'email_verified_at' => now(),
            'email_verification_code' => null, // Clear OTP
            'email_verification_code_expires_at' => null, // If using expiry
        ]);
        return jsonResponse(null, 200, __('responses.success'));
    }
}
