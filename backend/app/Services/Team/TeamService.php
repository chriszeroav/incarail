<?php

namespace App\Services\Team;

use App\Models\Team;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class TeamService
{
    public function paginate(?string $search, ?int $competitionId, int $perPage): LengthAwarePaginator
    {
        return Team::query()
            ->withCount('players')
            ->when($search, fn (Builder $q) => $q->whereLike('name', "%{$search}%", caseSensitive: false))
            ->when($competitionId, fn (Builder $q) => $q->whereHas(
                'competitions',
                fn (Builder $c) => $c->where('competitions.id', $competitionId)
            ))
            ->orderBy('name')
            ->paginate($perPage);
    }

    public function detail(Team $team): Team
    {
        return $team
            ->load(['players' => fn ($q) => $q->orderBy('name'), 'competitions'])
            ->loadCount('players');
    }
}