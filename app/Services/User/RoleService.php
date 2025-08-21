<?php

namespace App\Services\User;

use App\Models\User\Role;
use Exception;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RoleService
{
    /**
     * @throws Exception
     */
    public function getPaginatedOrAllRoles($request)
    {
        try {
            if ($request->has('per_page')) {
                return Role::query()
                    ->applySearch($request->search, $request->searchJoin)
                    ->latest()
                    ->paginate($request->per_page ?? 10);
            }

            return Role::query()
                ->applySearch($request->search, $request->searchJoin)->latest()->get();
        } catch (Exception $e) {
            throw new Exception($e->getMessage());
        }
    }

    /**
     * @throws Exception
     */
    public function find($id)
    {
        try {
            return Role::findOrFail($id);
        } catch (Exception $e) {
            throw new Exception($e->getMessage());
        }
    }

    /**
     * @throws Exception
     */
    public function create($data)
    {
        DB::beginTransaction();
        try {
            $guard = 'api';
            $role = Role::create([
                'name' => $data['name'],
                'guard_name' => $guard,
            ]);

            if (isset($data['permissions'])) {
                $permissions = Permission::whereIn('name', $data['permissions'])
                    ->where('guard_name', $guard)
                    ->get();
                $role->syncPermissions($permissions);
            }
            app(PermissionRegistrar::class)->forgetCachedPermissions();
            DB::commit();
            return $role->load('permissions');
        } catch (\Exception $e) {
            DB::rollBack();
            throw new \Exception($e->getMessage());
        }
    }

    /**
     * @throws Exception
     */
    public function update($id, $data)
    {
        DB::beginTransaction();
        try {
            $role = Role::findOrFail($id);
            $role->update(['name' => $data['name']]);

            if (isset($data['permissions'])) {
                $permissions = Permission::whereIn('name', $data['permissions'])->get();
                $role->syncPermissions($permissions);
            }
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            DB::commit();
            return $role->refresh()->load('permissions');
        } catch (Exception $e) {
            DB::rollBack();
            throw new Exception($e->getMessage());
        }
    }

    /**
     * @throws Exception
     */
    public function delete($id): void
    {
        DB::beginTransaction();
        try {
            $role = Role::findOrFail($id);
            $role->delete();
            DB::commit();
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        } catch (Exception $e) {
            DB::rollBack();
            throw new Exception($e->getMessage());
        }
    }
}
