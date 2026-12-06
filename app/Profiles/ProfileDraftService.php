<?php

declare(strict_types=1);

namespace App\Profiles;

use App\Profiles\Models\ProfileDraft;
use App\Resolvers\Profiles\ProfileDraftResolver;
use App\Support\Resolver\Attributes\Resolver;

/**
 * The profile drafts the profile and script editors change.
 */
final readonly class ProfileDraftService
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ProfileDraftResolver $draft,

    ) {}

    /**
     * The profile's draft, made first when the profile has none, locked for the change.
     */
    public function lockedDraftOf(ProfileKey $profile): ProfileDraft
    {
        ProfileDraft::createForKeys([$profile->key]);

        return $this->draft->lockedFor($profile)->resolve();
    }
}
