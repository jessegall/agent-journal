<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Resolvers;

use App\Agents\Resources\ProfileResource;
use App\Http\Pages\PageDataResolver;
use App\Sessions\Contracts\AgentProfileReader;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * The current profiles the owner can start an agent on, by key: those whose base runs attached to its terminal, as
 * the main agent does; a subagent's runs without one.
 *
 * @extends PageDataResolver<Collection<int, ProfileResource>>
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
