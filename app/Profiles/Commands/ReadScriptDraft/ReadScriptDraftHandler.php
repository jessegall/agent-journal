<?php

declare(strict_types=1);

namespace App\Profiles\Commands\ReadScriptDraft;

use App\Bus\Contracts\CommandHandler;
use Domain\Profiles\Processes\Readers\ProfileDraftReader;
use App\Profiles\Data\ProfileDraftData;
use App\Profiles\Models\Profile;
use App\Resolvers\Profiles\ProfileResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;

// ----------[ Scopes ]----------

#[Scoped(Profile::class, new PredicateScope('scriptsEditableBy', new Bind('profile'), new Bind('actor')))]

final readonly class ReadScriptDraftHandler implements CommandHandler
{
    /**
     * @param  ProfileResolver<Profile>  $profile
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ProfileResolver $profile,

        // ----------[ Dependencies ]----------

        private ProfileDraftReader $drafts,

    ) {}

    public function handle(ReadScriptDraftCommand $command): ProfileDraftData
    {
        $this->profile->resolve();

        return $this->drafts->draft($command->profile);
    }
}
