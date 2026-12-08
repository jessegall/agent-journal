<?php

declare(strict_types=1);

namespace App\Agents;

use App\Actors\Contracts\ActiveActorCounter;
use App\Actors\Dtos\Support\PresenceSelection;
use App\Actors\PresenceWindow;
use App\Agents\Models\Agent;
use App\Resolvers\Agents\PresentSessionResolver;
use Carbon\CarbonImmutable;

/**
 * Counts the present agent sessions in one count query; two present sessions of one agent count two.
 */
final readonly class AgentSessionCounter implements ActiveActorCounter
{
    public function __construct(private PresenceWindow $window) {}

    public static function type(): string
    {
        return Agent::storedType();
    }

    public function count(CarbonImmutable $observedAt): int
    {
        $selection = new PresenceSelection($observedAt, $this->window);

        return PresentSessionResolver::of($selection)->resolve()->count();
    }
}
