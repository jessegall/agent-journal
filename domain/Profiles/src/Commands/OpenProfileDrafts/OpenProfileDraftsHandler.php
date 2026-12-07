<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\OpenProfileDrafts;

use App\Bus\Contracts\CommandHandler;
use Domain\Profiles\Models\ProfileDraft;
use Domain\Profiles\Resolvers\ProfileDraftResolver;

/**
 * Locks the drafts the profiles have and makes the missing ones, in profile key order, so two callers lock them in the
 * same order.
 */
final readonly class OpenProfileDraftsHandler implements CommandHandler
{
    public function handle(OpenProfileDraftsCommand $command): void
    {
        $distinct = array_unique($command->profiles);
        $profiles = array_values($distinct);

        sort($profiles);

        $drafts = ProfileDraftResolver::lockedForProfiles($profiles)->resolve();

        $drafted = array_keys($drafts);

        foreach (array_diff($profiles, $drafted) as $profile) {
            ProfileDraft::create($profile);
        }
    }
}
