<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['external_id', 'team_id', 'name', 'position', 'shirt_number', 'nationality', 'date_of_birth'])]
class Player extends Model
{
    protected function casts(): array
    {
        return ['date_of_birth' => 'date'];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }
}
