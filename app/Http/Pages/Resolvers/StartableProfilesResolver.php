<?php

declare(strict_types=1);

namespace App\Http\Pages\Resolvers;

use App\Http\Pages\Resolver;
use App\Profiles\Data\ProfileKey;
use App\Profiles\Models\Profile;
use App\Sessions\Contracts\ProfileRepository;
use Illuminate\Database\Eloquent\Collection;

/**
 * The current profiles the owner can start an agent on, by key: those whose base runs attached to its terminal, as
 * the main agent does; a subagent's runs without one.
 *
 * @extends Resolver<Collection<int, Profile>>
 */
final class StartableProfilesResolver extends Resolver
{
    public function __construct(private readonly ProfileRepository $profiles) {}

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
