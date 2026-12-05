<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompetitionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'external_id' => $this->external_id,
            'code' => $this->code,
            'name' => $this->name,
            'type' => $this->type,
            'emblem' => $this->emblem,
            'area_name' => $this->area_name,
            'teams_synced_at' => $this->teams_synced_at?->toIso8601String(),
            'teams_count' => $this->whenCounted('teams'),
            'teams' => TeamResource::collection($this->whenLoaded('teams')),
        ];
    }
}
