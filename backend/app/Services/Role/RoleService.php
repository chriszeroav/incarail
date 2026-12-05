<?php

namespace App\Services\Role;

use Illuminate\Database\Eloquent\Collection;
use Spatie\Permission\Models\Role;

final class RoleService
{
    /** @return Collection<int, Role> */
    public function all(): Collection
    {
        return Role::query()
            ->where('guard_name', 'api')
            ->with('permissions')
            ->orderBy('name')
            ->get();
    }
}
