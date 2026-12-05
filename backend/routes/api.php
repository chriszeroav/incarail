<?php

use App\Enums\Permission;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\CompetitionController;
use App\Http\Controllers\PlayerController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1');

    Route::middleware('auth:api')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
    });
});

Route::middleware('auth:api')->group(function () {
    Route::get('users', [UserController::class, 'index'])
        ->middleware('permission:'.Permission::UsersView->value);
    Route::post('users', [UserController::class, 'store'])
        ->middleware('permission:'.Permission::UsersManage->value);
    Route::put('users/{user}', [UserController::class, 'update'])
        ->middleware('permission:'.Permission::UsersManage->value);
    Route::patch('users/{user}/status', [UserController::class, 'updateStatus'])
        ->middleware('permission:'.Permission::UsersManage->value);
    Route::get('roles', [RoleController::class, 'index'])
        ->middleware('permission:'.Permission::RolesView->value);

    Route::get('competitions', [CompetitionController::class, 'index'])
        ->middleware('permission:'.Permission::CompetitionsView->value);
    Route::get('competitions/{competition}', [CompetitionController::class, 'show'])
        ->where('competition', '[A-Za-z0-9]+')
        ->middleware('permission:'.Permission::CompetitionsView->value);

    Route::get('team', [TeamController::class, 'index'])
        ->middleware('permission:'.Permission::TeamsView->value);
    Route::get('team/{team}', [TeamController::class, 'show'])
        ->middleware('permission:'.Permission::TeamsView->value);

    Route::get('players', [PlayerController::class, 'index'])
        ->middleware('permission:'.Permission::PlayersView->value);
});