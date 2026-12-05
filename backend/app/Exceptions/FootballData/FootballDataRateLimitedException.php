<?php

namespace App\Exceptions\FootballData;

final class FootballDataRateLimitedException extends FootballDataException
{
    public function __construct(public readonly int $retryAfter)
    {
        parent::__construct("Se alcanzó el límite de peticiones a football-data. Intenta de nuevo en {$retryAfter} segundos.");
    }

    public function status(): int
    {
        return 429;
    }

    public function headers(): array
    {
        return ['Retry-After' => (string) $this->retryAfter];
    }
}
