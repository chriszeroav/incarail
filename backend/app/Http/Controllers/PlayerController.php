<?php

namespace App\Http\Controllers;

use App\Http\Requests\Player\ListPlayersRequest;
use App\Http\Resources\PlayerResource;
use App\Services\Player\PlayerService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PlayerController extends Controller
{
    public function __construct(private readonly PlayerService $players) {}

    public function index(ListPlayersRequest $request): AnonymousResourceCollection
    {
        return PlayerResource::collection($this->players->paginate(
            $request->validated('search'),
            $request->validated('team_id'),
            $request->validated('position'),
            (int) $request->validated('per_page', 20),
        ));
    }
}