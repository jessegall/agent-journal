<?php

declare(strict_types=1);

namespace Domain\Profiles\Shipping;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Profiles\Commands\RemoveShippedProfile\RemoveShippedProfileCommand;
use Domain\Profiles\Commands\WriteShippedProfile\WriteShippedProfileCommand;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Models\Profile;

/**
 * Keeps the profiles the journal ships as this version has them, but for what a user changed, in the name of its first owner.
 */
final readonly class ShippedProfileWriter
{
    public function __construct(
        private ShippedProfiles $shipped,
        private CurrentActor $current,
        private CommandBus $commands,
        private JournalOwners $owners,
    ) {}

    /**
     * Writes each shipped profile that differs from this version and takes away those it no longer ships; nothing
     * before the journal has a user.
     */
    public function write(): void
    {
        $shipped = $this->shipped->all();
        $changed = array_filter($shipped, self::isChanged(...), ARRAY_FILTER_USE_BOTH);
        $stale = Profile::query()->unchanged()->shippedOutside(array_keys($shipped))->textsOf('id');

        if ($changed === [] && $stale === []) {
            return;
        }

        foreach ($this->owners->first() as $owner) {
            $this->current->actingAs($owner->actorId(), fn () => $this->writeEach($changed, $stale));
        }
    }

    /**
     * Writes the profiles and takes away the stale ones, as the acting user.
     *
     * @param  array<string, CreateProfileData>  $profiles
     * @param  list<string>  $staleIds
     */
    private function writeEach(array $profiles, array $staleIds): void
    {
        foreach ($profiles as $key => $profile) {
            $this->commands->dispatch(new WriteShippedProfileCommand($key, $profile));
        }

        foreach ($staleIds as $profileId) {
            $this->commands->dispatch(new RemoveShippedProfileCommand($profileId));
        }
    }

    /**
     * Whether the journal still has to write the profile: one it has not yet, or one that differs from this version.
     */
    private static function isChanged(CreateProfileData $shipped, string $key): bool
    {
        return Profile::query()->withRemoved()->shippedAs($key)->option()
            ->map(static fn (Profile $profile): bool => $profile->isBehindShipped(Profile::versionOf($key, $shipped)))
            ->getOrElse(true);
    }
}
