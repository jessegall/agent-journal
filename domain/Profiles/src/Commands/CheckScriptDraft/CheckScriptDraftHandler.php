<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\CheckScriptDraft;

use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Profiles\Commands\OpenProfileDrafts\OpenProfileDraftsCommand;
use Domain\Profiles\Data\ProfileDraftData;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Models\ProfileDraft;
use Domain\Profiles\Processes\Readers\ProfileDraftReader;
use Domain\Profiles\Resolvers\ProfileDraftResolver;
use Domain\Profiles\Resolvers\ProfileResolver;
use Domain\Profiles\Resolvers\Scopes\ProfileDraftScope;
use Generator;

// ----------[ Scopes ]----------

#[Scoped(ProfileDraft::class, new ProfileDraftScope())]

#[Scoped(Profile::class, new PredicateScope('scriptsEditableBy', new Bind('profile'), new Bind('actor')))]

// ----------[ Attributes ]----------

#[Atomic]

final readonly class CheckScriptDraftHandler implements CommandHandler
{
    /**
     * @param  ProfileDraftResolver<ProfileDraft>  $draft
     * @param  ProfileResolver<Profile>  $profile
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('currentRevision')]
        private ProfileDraftResolver $draft,

        #[Lock]
        private ProfileResolver $profile,

        // ----------[ Dependencies ]----------

        private ProfileDraftReader $drafts,

    ) {}

    /**
     * @return Generator<int, OpenProfileDraftsCommand, mixed, ProfileDraftData>
     */
    public function handle(CheckScriptDraftCommand $command): Generator
    {
        $this->profile->resolve();

        yield new OpenProfileDraftsCommand([$command->profile->key]);

        $draft = $this->draft->resolve();

        $draft->assertWorkingVersion($command->workingVersion);

        return $this->drafts->workingCopy($draft);
    }
}
