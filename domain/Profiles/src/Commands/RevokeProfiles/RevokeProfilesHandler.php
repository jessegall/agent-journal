<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\RevokeProfiles;

use App\Bus\Contracts\CommandHandler;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Time\Contracts\ServerClock;
use Domain\Profiles\Resolvers\ProfileResolver;
use Domain\Profiles\Resolvers\Scopes\ProfileKeyScope;

/**
 * Retires each profile under its lock and its current revision exactly, in one transaction: sessions started from that
 * revision are refused new turns, and the revocation is raised once it commits.
 */
final readonly class RevokeProfilesHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ProfileResolver $profile,

        // ----------[ Dependencies ]----------

        private ServerClock $clock,

    ) {}

    public function handle(RevokeProfilesCommand $command): int
    {
        $keys = $command->keys;

        foreach ($keys as $key) {
            $profile = $this->profile->withScope(new ProfileKeyScope($key))->locked()->one()->resolve();

            $profile->assertHasRevision();

            $revision = $profile->currentRevision;

            $profile->retire();

            if (! $profile->hasRetired($revision)) {
                $profile->createProfileRevisionRetirement($revision, $this->clock->now());
            }
        }

        return count($keys);
    }
}
