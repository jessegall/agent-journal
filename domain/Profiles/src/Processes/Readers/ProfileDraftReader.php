<?php

declare(strict_types=1);

namespace Domain\Profiles\Processes\Readers;

use Domain\Profiles\Data\ProfileDraftData;
use Domain\Profiles\Models\ProfileDraft;
use App\Sessions\Support\StartProfileKey;
use Domain\Profiles\Resolvers\ProfileDraftResolver;
use Domain\Scripts\Contracts\ScriptChecker as ScriptCheckerContract;
use Domain\Scripts\Data\ScriptSource;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Reads a profile's shared draft with what checking it finds now, the same for the editor, the CLI and MCP.
 */
final readonly class ProfileDraftReader
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ProfileDraftResolver $draft,

        // ----------[ Dependencies ]----------

        private ScriptCheckerContract $checks,

    ) {}

    public function draft(StartProfileKey $profile): ProfileDraftData
    {
        $draft = $this->draft->forProfileOrNew($profile)->resolve();

        return $this->workingCopy($draft);
    }

    public function workingCopy(ProfileDraft $draft): ProfileDraftData
    {
        $source = $draft->workingSource();
        $check = $this->checks->check($source);

        return ProfileDraftData::fromCheck($draft->profile_key, $draft->revision, $source, $check, $draft->working_version);
    }

    /**
     * Checks source that may not be saved yet, as the draft at the given revision would hold it.
     */
    public function checked(StartProfileKey $profile, int $revision, ScriptSource $source): ProfileDraftData
    {
        return ProfileDraftData::fromCheck($profile, $revision, $source, $this->checks->check($source));
    }
}
