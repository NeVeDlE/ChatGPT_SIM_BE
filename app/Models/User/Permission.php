<?php

namespace App\Models\User;

use App\Traits\HasSearch;
use Spatie\Permission\Models\Permission as SpatiePermission;

class Permission extends SpatiePermission
{
    use HasSearch;

    // Define searchable fields
    public static array $searchable = [
        'name' => 'like',
        'guard_name' => 'like',
    ];
}
