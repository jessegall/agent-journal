<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Agents\Models\Agent;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Enums\ActorAbility;
use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Support\Resolver\AbstractResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * The driver each agent of a chat last ran on, keyed by its actor key; an actor that works in no session has none.
 *
 * @extends AbstractResolver<array<string, DriverKey>>
 */
#[Scoped]
final class AgentDriversResolver extends AbstractResolver
{
    /**
     * @param  list<ActorReference>  $actors
     */
    private function __construct(private readonly array $actors) {}

    /**
     * @param  list<ActorReference>  $actors
     */
    public static function forActors(array $actors): self
    {
        return self::construct(actors: $actors);
    }

    /**
     * @return array<string, DriverKey>
     */
    protected function resolveValue(): array
    {
        $sessionActors = array_filter($this->actors, ActorAbility::WorksInSessions->isHeldBy(...));
        $agentIds = array_values(array_map(self::idOf(...), $sessionActors));
        $agents = Agent::query()->whereKey($agentIds)->loadingLatestSession()->limit(count($agentIds))->get();
        $drivers = [];

        foreach ($agents as $agent) {
            $driver = $agent->latestSession?->driver_key;

            if ($driver !== null) {
                $drivers[Agent::storedType().':'.$agent->id] = $driver;
            }
        }

        return $drivers;
    }

    private static function idOf(ActorReference $actor): string
    {
        return $actor->id;
    }
}
