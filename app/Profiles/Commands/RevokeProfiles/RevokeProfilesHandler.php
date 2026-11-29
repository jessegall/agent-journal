<?php

declare(strict_types=1);

namespace App\Profiles\Commands\RevokeProfiles;

use App\Bus\Answers\AfterCommit;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Events\Accounts\ProfileRevisionRevoked;
use App\Models\Profiles\Profile;
use App\Models\Profiles\ProfileRevision;
use App\Sessions\Commands\HoldProfileRevision\HoldProfileRevisionCommand;
use App\Values\ProfileKey;
use Generator;

/**
 * Retires each profile, retains the fence of the sessions started from its current revision in the same transaction,
 * and notifies other subscribers once the revocation committed.
 */
#[AtomicChildren('Each revision is held in the transaction that retires its profile.')]
final readonly class RevokeProfilesHandler implements CommandHandler
{
    /**
     * @return Generator<int, HoldProfileRevisionCommand|AfterCommit, string|null, int>
     */
    public function handle(RevokeProfilesCommand $command): Generator
    {
        $profiles = array_map(Profile::findLockedByKey(...), $command->keys);

        foreach ($profiles as $profile) {
            $revision = ProfileRevision::findCurrentOf($profile);
            $profile->retire();

            yield new HoldProfileRevisionCommand($profile->key, $revision->revision);

            yield new AfterCommit(new ProfileRevisionRevoked(
                ProfileKey::from($profile->key),
                $revision->revision,
                $revision->id,
            ));
        }

        return count($profiles);
    }
}
