<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Sessions\Contracts\AgentProfileReader;
use App\Deprecated\Sessions\Data\StartableProfileData;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * The current profiles the owner can start an agent on, by key: those whose base runs attached to its terminal, as
 * the main agent does; a subagent's runs without one.
 *
 * @extends PageDataResolver<Collection<int, StartableProfileData>>
 */
#[Scoped]
final class ProfilesDataResolver extends PageDataResolver
{
    public function __construct(private readonly AgentProfileReader $profiles) {}

    protected function resolveValue(): Collection
    {
        return $this->profiles->startableMainProfiles();
    }
}
