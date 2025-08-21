<?php

namespace App\Models\User;

use App\Traits\HasSearch;
use Spatie\Permission\Models\Role as SpatieRole;

class Role extends SpatieRole
{
    use HasSearch;

    // Define searchable fields
    public static array $searchable = [
        'name' => 'like',
        'guard_name' => 'like',
    ];
}
