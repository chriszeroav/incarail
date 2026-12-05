<?php

namespace App\Http\Controllers;

use App\Http\Requests\Team\ListTeamsRequest;
use App\Http\Resources\TeamResource;
use App\Models\Team;
use App\Services\Team\TeamService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TeamController extends Controller
{
    public function __construct(private readonly TeamService $teams) {}

    public function index(ListTeamsRequest $request): AnonymousResourceCollection
    {
        return TeamResource::collection($this->teams->paginate(
            $request->validated('search'),
            $request->validated('competition_id'),
            (int) $request->validated('per_page', 15),
        ));
    }

    public function show(Team $team): TeamResource
    {
        return new TeamResource($this->teams->detail($team));
    }
}