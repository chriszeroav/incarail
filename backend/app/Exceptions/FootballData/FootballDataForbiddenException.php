<?php

namespace App\Exceptions\FootballData;

final class FootballDataForbiddenException extends FootballDataException
{
    public function __construct()
    {
        parent::__construct('La competición no está disponible en el plan gratuito de football-data.');
    }

    public function status(): int
    {
        return 403;
    }
}
