<?php

namespace App\Services\User;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class UserService
{
    public function paginate(?string $search, int $perPage): LengthAwarePaginator
    {
        return User::query()
            ->with('roles')
            ->when($search, fn (Builder $query) => $query->where(
                fn (Builder $q) => $q
                    ->whereLike('name', "%{$search}%", caseSensitive: false)
                    ->orWhereLike('email', "%{$search}%", caseSensitive: false)
            ))
            ->orderBy('name')
            ->paginate($perPage);
    }

    /** @param array{name: string, email: string, password: string, role: string} $data */
    public function create(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'is_active' => true,
            ]);

            $user->syncRoles([$data['role']]);

            return $user->load('roles');
        });
    }

    /** @param array{name?: string, email?: string, password?: ?string, role?: string} $data */
    public function update(User $user, array $data, User $actor): User
    {
        if (isset($data['role']) && $user->is($actor) && ! $user->hasRole($data['role'])) {
            throw ValidationException::withMessages([
                'role' => 'No puedes cambiar tu propio rol.',
            ]);
        }

        return DB::transaction(function () use ($user, $data) {
            $user->fill(array_intersect_key($data, array_flip(['name', 'email'])));

            if (! empty($data['password'])) {
                $user->password = $data['password'];
            }

            $user->save();

            if (isset($data['role'])) {
                $user->syncRoles([$data['role']]);
            }

            return $user->load('roles');
        });
    }

    public function setStatus(User $user, bool $isActive, User $actor): User
    {
        if (! $isActive && $user->is($actor)) {
            throw ValidationException::withMessages([
                'is_active' => 'No puedes desactivar tu propia cuenta.',
            ]);
        }

        $user->update(['is_active' => $isActive]);

        if (! $isActive) {
            $user->tokens()->update(['revoked' => true]);
        }

        return $user->load('roles');
    }
}
