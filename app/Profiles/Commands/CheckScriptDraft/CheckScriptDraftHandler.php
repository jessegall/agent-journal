<?php

declare(strict_types=1);

namespace App\Profiles\Commands\CheckScriptDraft;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Readers\ProfileDraftReader;
use App\Profiles\Data\ProfileDraftData;
use App\Profiles\Models\Profile;
use App\Resolvers\Profiles\ProfileDraftResolver;
use App\Resolvers\Profiles\ProfileResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;

// ----------[ Scopes ]----------

#[Scoped(Profile::class, new PredicateScope('scriptsEditableBy', new Bind('profile'), new Bind('actor')))]

final readonly class CheckScriptDraftHandler implements CommandHandler
{
    /**
     * @param  ProfileResolver<Profile>  $profile
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ProfileDraftResolver $draft,

        #[Lock]
        private ProfileResolver $profile,

        // ----------[ Dependencies ]----------

        private ProfileDraftReader $drafts,

    ) {}

    public function handle(CheckScriptDraftCommand $command): ProfileDraftData
    {
        $this->profile->resolve();
        $draft = $this->draft->forProfileOrNew($command->profile)->resolve();
        $draft->assertWorkingVersion($command->workingVersion);

        return $this->drafts->workingCopy($draft);
    }
}
