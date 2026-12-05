<?php

namespace App\Http\Controllers;

use App\Enums\Permission;
use App\Http\Resources\CompetitionResource;
use App\Services\FootballData\CompetitionSyncService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CompetitionController extends Controller
{
    public function __construct(private readonly CompetitionSyncService $competitions) {}

    public function index(): AnonymousResourceCollection
    {
        return CompetitionResource::collection($this->competitions->all());
    }

    public function show(Request $request, string $competition): CompetitionResource
    {
        $canImport = $request->user()->can(Permission::CompetitionsImport->value);

        return new CompetitionResource($this->competitions->find($competition, $canImport));
    }
}