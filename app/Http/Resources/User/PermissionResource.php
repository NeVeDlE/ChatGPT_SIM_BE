<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PermissionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
        ];
    }
    public static function groupByConfig($permissions): array
    {
        $grouped = [];

        foreach (config('permissions') as $group => $groupPermissions) {
            $grouped[$group] = $permissions
                ->whereIn('name', $groupPermissions)
                ->values()
                ->map(function ($permission) {
                    return new self($permission);
                });
        }

        return $grouped;
    }
}
