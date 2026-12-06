<?php

declare(strict_types=1);

namespace App\Profiles\Commands\RevokeProfiles;

use App\Bus\Contracts\CommandHandler;
use App\Profiles\Data\ProfileKey;
use App\Profiles\Models\ProfileRevisionRetirement;
use App\Resolvers\Profiles\ProfileResolver;
use App\Resolvers\Profiles\ProfileRevisionResolver;
use App\Resolvers\Profiles\Scopes\CurrentProfileRevisionScope;
use App\Resolvers\Profiles\Scopes\ProfileKeyScope;
use App\Support\Time\Contracts\ServerClock;

/**
 * Retires each profile under its lock and its current revision exactly, in one transaction: sessions started from that
 * revision are refused new turns, and the revocation is raised once it commits.
 */
final readonly class RevokeProfilesHandler implements CommandHandler
{
    public function __construct(private ServerClock $clock) {}

    public function handle(RevokeProfilesCommand $command): int
    {
        foreach ($command->keys as $key) {
            $profile = ProfileResolver::withScope(new ProfileKeyScope($key))->locked()->one()->resolve();
            $revision = ProfileRevisionResolver::withScope(new CurrentProfileRevisionScope($profile))->one()->resolve();
            $profile->retire();
            ProfileRevisionRetirement::create(ProfileKey::fromString($profile->key), $revision, $this->clock->now());
        }

        return count($command->keys);
    }
}
