<?php

namespace App\Http\Controllers\API\User\Roles;

use App\Http\Controllers\Controller;
use App\Http\Resources\User\PermissionResource;
use App\Services\User\PermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class PermissionController extends Controller
{
    public function __construct(protected PermissionService $permissionService)
    {
    }

    public function index(Request $request)
    {
        try {
            $permissions = $this->permissionService->getAll($request);
        } catch (\Throwable $e) {
            Log::info($e->getMessage(), ['module' => 'user']);
            return errorResponse($e->getMessage());
        }
        return response()->json(
            PermissionResource::groupByConfig($permissions)
        );
    }

    public function show($id)
    {
        try {
            $permission = $this->permissionService->find($id);
            return jsonResponse(new PermissionResource($permission), Response::HTTP_OK, __('responses.success'));
        } catch (\Throwable $e) {
            return errorResponse(__('responses.failed'), Response::HTTP_NOT_FOUND);
        }
    }
}
