<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\OpenProfileDrafts;

use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Profiles\Commands\Support\ProfileCommandHandler;
use Domain\Profiles\Models\ProfileDraft;
use Domain\Profiles\Resolvers\ProfileDraftResolver;
use Illuminate\Database\Eloquent\Collection;

/**
 * Locks the drafts the profiles have and makes the missing ones, in profile key order, so two callers lock them in the
 * same order.
 */
final readonly class OpenProfileDraftsHandler extends ProfileCommandHandler
{
    /**
     * @param  ProfileDraftResolver<Collection<int, ProfileDraft>>  $drafts
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Lock, Scoped(ProfileDraftResolver::OF_PROFILES, ProfileDraftResolver::IN_PROFILE_ORDER)]
        private ProfileDraftResolver $drafts,

    ) {}

    public function handle(OpenProfileDraftsCommand $command): void
    {
        $distinct = array_unique($command->profiles);
        $profiles = array_values($distinct);

        sort($profiles);

        $drafted = $this->drafts->resolve()->pluck('profile_key')->all();

        foreach (array_diff($profiles, $drafted) as $profile) {
            ProfileDraft::create($profile);
        }
    }
}
