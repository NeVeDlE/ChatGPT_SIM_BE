<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Http\Resources\User\UserResource;
use App\Requests\User\StoreUserRequest;
use App\Requests\User\UpdateUserRequest;
use App\Services\User\UserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Symfony\Component\HttpFoundation\Response;

class UserController extends Controller
{
    protected UserService $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
        $this->middleware(PermissionMiddleware::class . ':view_users')->only(['index', 'show']);
        $this->middleware(PermissionMiddleware::class . ':create_users')->only(['store']);
        $this->middleware(PermissionMiddleware::class . ':edit_users')->only(['update']);
        $this->middleware(PermissionMiddleware::class . ':delete_users')->only(['destroy']);
    }

    /**
     * Display a list of users.
     */
    public function index(Request $request)
    {

        try {
            $users = $this->userService->getPaginatedOrAllUsers($request);
        } catch (\Throwable $e) {
            Log::info($e->getMessage(),['module'=>'user']);
            return errorResponse($e->getMessage());
        }
        if ($request->has('per_page')) {
            return paginatedResponse( UserResource::collection($users), Response::HTTP_OK, __('responses.success'));
        }
        return jsonResponse(data: UserResource::collection($users), message: __('responses.success'));
    }

    /**
     * Store a newly created user.
     */
    public function store(StoreUserRequest $request)
    {
        try {
            $data      = $request->validated();
            $needsLink = empty($data['password']);

            if ($needsLink) {
                $data['password'] = Str::random(16);
            }

            $user = $this->userService->create($data);

            if ($needsLink) {
                $this->userService->sendPasswordSetupLink($user);
            }
            return jsonResponse(new UserResource($user), Response::HTTP_CREATED, __('responses.success'));
        } catch (\Throwable $e) {
            Log::info($e->getMessage(),['module'=>'user']);
            return errorResponse(__('responses.failed'), Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Display the specified user.
     */
    public function show($id)
    {
        try {
            $user = $this->userService->show($id);
            return jsonResponse(new UserResource($user), Response::HTTP_OK, __('responses.success'));
        } catch (\Throwable $e) {
            Log::info($e->getMessage(),['module'=>'user']);
            return errorResponse(__('responses.failed'), Response::HTTP_NOT_FOUND);
        }
    }

    /**
     * Update the specified user.
     */
    public function update(UpdateUserRequest $request, $id)
    {
        try {
            $user = $this->userService->update($id, $request->validated());
            return jsonResponse(new UserResource($user), Response::HTTP_OK, __('responses.success'));
        } catch (\Throwable $e) {
            Log::info($e->getMessage(),['module'=>'user']);
            return errorResponse(__('responses.failed'), Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Remove the specified user.
     */
    public function destroy($id)
    {
        try {
            $this->userService->delete($id);
            return jsonResponse(null, Response::HTTP_OK, __('responses.success'));
        } catch (\Throwable $e) {
            Log::info($e->getMessage(),['module'=>'user']);
            return errorResponse(__('responses.failed'), Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    public function updateLanguage(Request $request)
    {
        $request->validate([
            'preferred_language' => 'required|string|in:en,ar',
        ]);

        $user = $request->user();
        $user->preferred_language = $request->preferred_language;
        $user->save();

        return jsonResponse(null, 200, __('responses.success'));
    }


}
