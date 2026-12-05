<?php

namespace App\Services\FootballData;

use App\Exceptions\FootballData\FootballDataException;
use App\Models\Competition;
use App\Models\Player;
use App\Models\Team;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class CompetitionSyncService
{
    public function __construct(private readonly FootballDataClient $client) {}

    /** @return Collection<int, Competition> */
    public function all(): Collection
    {
        if ($this->competitionsAreStale()) {
            try {
                $this->syncCompetitions();
            } catch (FootballDataException $e) {
                if (! Competition::query()->exists()) {
                    throw $e;
                }
            }
        }

        return Competition::query()->withCount('teams')->orderBy('name')->get();
    }

    public function find(string $identifier, bool $canImport): Competition
    {
        $competition = $this->findLocal($identifier);

        if ($canImport && $this->teamsAreStale($competition)) {
            try {
                $competition = $this->importTeams($identifier);
            } catch (FootballDataException $e) {
                if ($competition?->teams_synced_at === null) {
                    throw $e;
                }
            }
        }

        if ($competition === null) {
            throw (new ModelNotFoundException())->setModel(Competition::class, [$identifier]);
        }

        return $competition
            ->load(['teams' => fn ($query) => $query->withCount('players')->orderBy('name')])
            ->loadCount('teams');
    }

    private function findLocal(string $identifier): ?Competition
    {
        return ctype_digit($identifier)
            ? Competition::query()->where('external_id', (int) $identifier)->first()
            : Competition::query()->where('code', strtoupper($identifier))->first();
    }

    private function competitionsAreStale(): bool
    {
        $lastSync = Competition::query()->max('updated_at');

        return $lastSync === null || Carbon::parse($lastSync)->lt($this->freshnessLimit());
    }

    private function teamsAreStale(?Competition $competition): bool
    {
        return $competition?->teams_synced_at === null
            || $competition->teams_synced_at->lt($this->freshnessLimit());
    }

    private function freshnessLimit(): Carbon
    {
        return now()->subHours(config('services.football_data.cache_ttl_hours'));
    }

    private function syncCompetitions(): void
    {
        $rows = collect($this->client->competitions())
            ->map(fn (array $c) => [
                'external_id' => $c['id'],
                'code' => $c['code'] ?? null,
                'name' => $c['name'],
                'type' => $c['type'] ?? null,
                'emblem' => $c['emblem'] ?? null,
                'area_name' => $c['area']['name'] ?? null,
            ])
            ->all();

        Competition::upsert($rows, ['external_id'], ['code', 'name', 'type', 'emblem', 'area_name']);
    }

    private function importTeams(string $identifier): Competition
    {
        $payload = $this->client->competitionTeams($identifier);

        return DB::transaction(function () use ($payload) {
            $data = $payload['competition'];

            $competition = Competition::updateOrCreate(
                ['external_id' => $data['id']],
                [
                    'code' => $data['code'] ?? null,
                    'name' => $data['name'],
                    'type' => $data['type'] ?? null,
                    'emblem' => $data['emblem'] ?? null,
                    'teams_synced_at' => now(),
                ],
            );

            $teams = collect($payload['teams'] ?? [])->unique('id')->values();

            Team::upsert(
                $teams->map(fn (array $t) => $this->teamRow($t))->all(),
                ['external_id'],
                ['name', 'short_name', 'tla', 'crest', 'venue', 'founded', 'club_colors', 'website'],
            );

            $teamIds = Team::query()->whereIn('external_id', $teams->pluck('id'))->pluck('id', 'external_id');
            $competition->teams()->sync($teamIds->values());

            $players = $teams
                ->flatMap(fn (array $t) => collect($t['squad'] ?? [])
                    ->map(fn (array $p) => $this->playerRow($p, $teamIds[$t['id']])))
                ->unique('external_id')
                ->values();

            if ($players->isNotEmpty()) {
                Player::upsert(
                    $players->all(),
                    ['external_id'],
                    ['team_id', 'name', 'position', 'shirt_number', 'nationality', 'date_of_birth'],
                );
            }

            return $competition;
        });
    }

    /** @param array<string, mixed> $team */
    private function teamRow(array $team): array
    {
        return [
            'external_id' => $team['id'],
            'name' => $team['name'],
            'short_name' => $team['shortName'] ?? null,
            'tla' => $team['tla'] ?? null,
            'crest' => $team['crest'] ?? null,
            'venue' => $team['venue'] ?? null,
            'founded' => $team['founded'] ?? null,
            'club_colors' => $team['clubColors'] ?? null,
            'website' => $team['website'] ?? null,
        ];
    }

    /** @param array<string, mixed> $player */
    private function playerRow(array $player, int $teamId): array
    {
        return [
            'external_id' => $player['id'],
            'team_id' => $teamId,
            'name' => $player['name'],
            'position' => $player['position'] ?? null,
            'shirt_number' => $player['shirtNumber'] ?? null,
            'nationality' => $player['nationality'] ?? null,
            'date_of_birth' => $player['dateOfBirth'] ?? null,
        ];
    }
}