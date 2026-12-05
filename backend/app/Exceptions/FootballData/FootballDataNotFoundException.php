<?php

namespace App\Exceptions\FootballData;

final class FootballDataNotFoundException extends FootballDataException
{
    public function __construct()
    {
        parent::__construct('La competición no existe en football-data.');
    }

    public function status(): int
    {
        return 404;
    }
}
