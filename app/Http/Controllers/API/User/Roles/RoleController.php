<?php

namespace App\Http\Controllers\API\User\Roles;

use App\Http\Controllers\Controller;
use App\Http\Resources\User\RoleResource;
use App\Requests\User\StoreRoleRequest;
use App\Requests\User\UpdateRoleRequest;
use App\Services\User\RoleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Symfony\Component\HttpFoundation\Response;


class RoleController extends Controller
{
    protected RoleService $roleService;

    public function __construct(RoleService $roleService)
    {
        $this->roleService = $roleService;
        $this->middleware(PermissionMiddleware::class . ':view_roles')->only(['index', 'show']);
        $this->middleware(PermissionMiddleware::class . ':create_roles')->only(['store']);
        $this->middleware(PermissionMiddleware::class . ':edit_roles')->only(['update']);
        $this->middleware(PermissionMiddleware::class . ':delete_roles')->only(['destroy']);
    }

    public function index(Request $request)
    {
        try {
            $roles = $this->roleService->getPaginatedOrAllRoles($request);
        } catch (\Throwable $e) {
            Log::info($e->getMessage(),['module'=>'user']);
            return errorResponse($e->getMessage());
        }
        if ($request->has('per_page')) {
            return paginatedResponse( RoleResource::collection($roles), Response::HTTP_OK,  __('responses.success'));
        }
        return jsonResponse(data: RoleResource::collection($roles), message:  __('responses.success'));
    }

    public function show($id)
    {
        try {
            $role = $this->roleService->find($id);
            return jsonResponse(new RoleResource($role), Response::HTTP_OK, __('responses.success'));
        } catch (\Throwable $e) {
            return errorResponse( __('responses.failed'), Response::HTTP_NOT_FOUND);
        }
    }

    public function store(StoreRoleRequest $request)
    {
        try {
            $role = $this->roleService->create($request->validated());
            return jsonResponse(new RoleResource($role), Response::HTTP_CREATED, __('responses.success'));
        } catch (\Throwable $e) {
            return errorResponse( __('responses.failed'), Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    public function update(UpdateRoleRequest $request, $id)
    {
        try {
            $role = $this->roleService->update($id, $request->validated());
            return jsonResponse(new RoleResource($role), Response::HTTP_OK, __('responses.success'));
        } catch (\Throwable $e) {
            return errorResponse( __('responses.failed'), Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    public function destroy($id)
    {
        try {
            $this->roleService->delete($id);
            return jsonResponse(null, Response::HTTP_OK, __('responses.success'));
        } catch (\Throwable $e) {
            return errorResponse( __('responses.failed'), Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
