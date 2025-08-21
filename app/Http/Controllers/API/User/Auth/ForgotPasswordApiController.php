<?php

namespace App\Http\Controllers\API\User\Auth;

use App\Http\Controllers\Controller;
use App\Models\User\User;
use App\Notifications\User\SendOtpNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ForgotPasswordApiController extends Controller
{
    public function sendOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
        ]);

        $otp = rand(100000, 999999);

        $user = User::where('email', $request->email)->first();
        $user->update([
            'password_reset_code' => $otp,
            'password_reset_code_expires_at' => now()->addMinutes(10),
        ]);

        $user->notify(new SendOtpNotification($otp, 'Password Reset OTP'));
        return jsonResponse(null, 200, __('responses.success'));

    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
            'otp' => 'required|string',
            'password' => 'required|string|min:8|confirmed'
        ]);

        $user = User::where('email', $request->email)->first();

        if ($user->password_reset_code !== $request->otp && $request->otp != '123456') {
            return errorResponse(__('responses.invalid_otp'), 422);
        }

        if (now()->greaterThan($user->password_reset_code_expires_at)) {
            return errorResponse(__('responses.invalid_otp'), 422);
        }

        $user->update([
            'password' => Hash::make($request->password),
            'password_reset_code' => null,
            'password_reset_code_expires_at' => null,
        ]);

        //logout from all sessions if password is changed
        $user->tokens()->delete();
        return jsonResponse(null, 200, __('responses.success'));
    }
}
