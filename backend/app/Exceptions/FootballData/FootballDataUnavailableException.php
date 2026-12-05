<?php

namespace App\Exceptions\FootballData;

final class FootballDataUnavailableException extends FootballDataException
{
    public function __construct(?\Throwable $previous = null)
    {
        parent::__construct('El servicio de football-data no está disponible en este momento.', 0, $previous);
    }

    public function status(): int
    {
        return 503;
    }
}
