<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Resolvers;

use App\Http\Pages\PageDataResolver;
use Domain\Profiles\Models\Profile;
use App\Profiles\Resources\ProfileResource;
use Domain\Profiles\Resolvers\ProfileResolver;
use App\Sessions\Contracts\ProfileRepository;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * The current profiles the owner can start an agent on, by key: those whose base runs attached to its terminal, as
 * the main agent does; a subagent's runs without one.
 *
 * @extends PageDataResolver<Collection<int, ProfileResource>>
 */
#[Scoped]
final class ProfilesResolver extends PageDataResolver
{
    public function __construct(private readonly ProfileRepository $profiles) {}

    protected function resolveValue(): Collection
    {
        return ProfileResolver::current()->many()->resolve()->map($this->startable(...))->filter()->values();
    }

    private function startable(Profile $profile): ProfileResource|null
    {
        $snapshot = $this->profiles->snapshotFor($profile->key);

        if (! $snapshot->isAttachable() || $snapshot->base->isScriptEditor()) {
            return null;
        }

        return new ProfileResource($profile->key, $profile->label, $profile->description, $snapshot->driverDefaults);
    }
}
