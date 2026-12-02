<?php

declare(strict_types=1);

namespace App\Profiles\Resolvers;

use App\Models\Profiles\Profile;
use App\Profiles\Data\ProfileKey;
use App\Resolvers\Resolver;
use App\Sessions\Contracts\ProfileResolver;
use Illuminate\Database\Eloquent\Collection;

/**
 * The current profiles the owner can start an agent on, by key: those whose base runs attached to its terminal, as
 * the main agent does; a subagent's runs without one.
 *
 * @extends Resolver<Collection<int, Profile>>
 */
final class StartableProfilesResolver extends Resolver
{
    public function __construct(private readonly ProfileResolver $profiles) {}

    public function resolve(): Collection
    {
        return Profile::findCurrent()
            ->filter(fn (Profile $profile) => $this->isAttachable($profile))
            ->values();
    }

    private function isAttachable(Profile $profile): bool
    {
        return $this->profiles->snapshotFor(ProfileKey::fromString($profile->key))->isAttachable();
    }
}
