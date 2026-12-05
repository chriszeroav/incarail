<?php

namespace App\Exceptions\FootballData;

use RuntimeException;

abstract class FootballDataException extends RuntimeException
{
    abstract public function status(): int;

    /** @return array<string, string> */
    public function headers(): array
    {
        return [];
    }
}
