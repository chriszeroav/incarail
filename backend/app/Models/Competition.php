<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['external_id', 'code', 'name', 'type', 'emblem', 'area_name', 'teams_synced_at'])]
class Competition extends Model
{
    protected function casts(): array
    {
        return ['teams_synced_at' => 'datetime'];
    }

    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class);
    }
}
