<?php

namespace App\Http\Controllers;

use App\Http\Resources\RoleResource;
use App\Services\Role\RoleService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class RoleController extends Controller
{
    public function __construct(private readonly RoleService $roleService) {}

    public function index(): AnonymousResourceCollection
    {
        return RoleResource::collection($this->roleService->all());
    }
}
