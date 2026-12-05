<?php

namespace App\Services\Player;

use App\Models\Player;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class PlayerService
{
    public function paginate(?string $search, ?int $teamId, ?string $position, int $perPage): LengthAwarePaginator
    {
        return Player::query()
            ->with('team')
            ->when($search, fn (Builder $q) => $q->whereLike('name', "%{$search}%", caseSensitive: false))
            ->when($teamId, fn (Builder $q) => $q->where('team_id', $teamId))
            ->when($position, fn (Builder $q) => $q->where('position', $position))
            ->orderBy('name')
            ->paginate($perPage);
    }
}