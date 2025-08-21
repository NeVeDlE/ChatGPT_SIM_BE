<?php

namespace App\Services\User;

use App\Models\User\Permission;
use Exception;

class PermissionService
{
    /**
     * @throws Exception
     */
    public function getAll($request)
    {
        try {
            return Permission::query()
                ->applySearch($request->search, $request->searchJoin ?? 'and')
                ->get();
        } catch (Exception $e) {
            throw new \Exception($e->getMessage());
        }
    }

    /**
     * @throws Exception
     */
    public function find($id)
    {
        try {
            return Permission::findOrFail($id);
        } catch (Exception $e) {
            throw new Exception($e->getMessage());
        }
    }
}
