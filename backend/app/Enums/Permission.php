<?php

namespace App\Enums;

enum Permission: string
{
    case CompetitionsView = 'competitions.view';
    case CompetitionsImport = 'competitions.import';
    case TeamsView = 'teams.view';
    case PlayersView = 'players.view';
    case UsersView = 'users.view';
    case UsersManage = 'users.manage';
    case RolesView = 'roles.view';
    case RolesManage = 'roles.manage';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
