<?php

namespace App\Services\FootballData;

use App\Exceptions\FootballData\FootballDataForbiddenException;
use App\Exceptions\FootballData\FootballDataNotFoundException;
use App\Exceptions\FootballData\FootballDataRateLimitedException;
use App\Exceptions\FootballData\FootballDataUnavailableException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;

final class FootballDataClient
{
    private const RATE_LIMITER_KEY = 'football-data:requests';
    private const WINDOW_SECONDS = 60;

    public function __construct(
        private readonly string $baseUrl,
        private readonly string $token,
        private readonly int $maxRequestsPerMinute,
        private readonly int $timeout,
    ) {}

    /** @return list<array<string, mixed>> */
    public function competitions(): array
    {
        return $this->get('/competitions')['competitions'] ?? [];
    }

    /** @return array<string, mixed> */
    public function competitionTeams(string $competition): array
    {
        return $this->get("/competitions/{$competition}/teams");
    }

    /** @return array<string, mixed> */
    private function get(string $path): array
    {
        $this->reserveSlot();

        try {
            $response = Http::baseUrl($this->baseUrl)
                ->withHeaders(['X-Auth-Token' => $this->token])
                ->acceptJson()
                ->timeout($this->timeout)
                ->get($path);
        } catch (ConnectionException $e) {
            throw new FootballDataUnavailableException($e);
        }

        return $this->handle($response);
    }

    /** @return array<string, mixed> */
    private function handle(Response $response): array
    {
        return match (true) {
            $response->successful() => $response->json(),
            $response->status() === 404 => throw new FootballDataNotFoundException(),
            $response->status() === 403 => throw new FootballDataForbiddenException(),
            $response->status() === 429 => throw new FootballDataRateLimitedException(
                (int) ($response->header('X-RequestCounter-Reset') ?: self::WINDOW_SECONDS)
            ),
            default => throw new FootballDataUnavailableException(),
        };
    }

    private function reserveSlot(): void
    {
        if (RateLimiter::tooManyAttempts(self::RATE_LIMITER_KEY, $this->maxRequestsPerMinute)) {
            throw new FootballDataRateLimitedException(RateLimiter::availableIn(self::RATE_LIMITER_KEY));
        }

        RateLimiter::hit(self::RATE_LIMITER_KEY, self::WINDOW_SECONDS);
    }
}