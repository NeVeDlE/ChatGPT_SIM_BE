<?php

namespace App\Http\Controllers\API\User\Auth;

use App\Http\Controllers\Controller;
use App\Http\Resources\User\UserResource;
use App\Models\User\User;
use App\Requests\User\StoreUserRequest;
use App\Requests\User\UpdateProfileRequest;
use App\Services\User\UserService;
use Illuminate\Auth\Events\Authenticated;
use Illuminate\Auth\Events\Logout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class AuthApiController extends Controller
{
    public function __construct(protected UserService $userService)
    {
    }

    /**
     * Register a new user.
     */
    public function register(StoreUserRequest $request)
    {
        try {
            $data = $request->validated();
            if (isset($data['role'])) {
                unset($data['role']);
            }
            $user = $this->userService->create($data);

            $token = $user->createToken('auth_token')->plainTextToken;

            $user->sendEmailVerificationNotification();

            return jsonResponse([
                'user' => new UserResource($user),
                'access_token' => $token,
                'token_type' => 'Bearer'
            ], Response::HTTP_CREATED);
        } catch (\Throwable $e) {
            Log::info($e->getMessage(), ['module' => 'user']);
            return errorResponse($e->getMessage(), Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
    public function completePasswordSetup(Request $r)
    {
        $r->validate([
            'token'    => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);
        $token    = $r->input('token');
        $password = $r->input('password');

        $this->userService->completePasswordSetup($token, $password);

        return jsonResponse(
            null,
            Response::HTTP_OK,
            __('Your password has been set. You may now log in.')
        );
    }

    /**
     * Login an existing user.
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return errorResponse(__('responses.failed'), 422);
        }

        $token = $user->createToken('auth_token')->plainTextToken;
        event(new Authenticated('api', $user));
        return jsonResponse([
            'user' => new UserResource($user),
            'access_token' => $token,
            'token_type' => 'Bearer'
        ], Response::HTTP_OK, __('responses.success'));
    }

    public function updateProfile(UpdateProfileRequest $request)
    {
        $user = Auth::user();
        $data = $request->validated();

        // Optional: reset email verification if email changed
        if (isset($data['email']) && $data['email'] !== $user->email) {
            $user->email_verified_at = null;
            $user->email_verification_code = null;
            $user->sendEmailVerificationNotification();
        }

        $user->update($data);

        return jsonResponse(new UserResource($user), Response::HTTP_OK, __('responses.success'));
    }

    /**
     * Change the authenticated user's password.
     */
    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'new_password' => 'required|string|min:8|max:26|confirmed',
        ]);

        $user = Auth::user();

        if (!Hash::check($request->current_password, $user->password)) {
            return errorResponse(__('responses.failed'), 422);
        }

        $user->update([
            'password' => Hash::make($request->new_password),
        ]);

        return jsonResponse(null, Response::HTTP_OK, __('responses.success'));
    }


    /**
     * Get the authenticated user's details.
     */
    public function profile(Request $request)
    {
        return jsonResponse(new UserResource(Auth::user()), Response::HTTP_OK, __('responses.success'));
    }

    /**
     * Logout the authenticated user.
     */
    public function logout(Request $request)
    {
        event(new Logout('api', auth()->user()));
        $request->user()->currentAccessToken()->delete();

        return jsonResponse(null, Response::HTTP_OK, __('responses.logout_success'));
    }
}
