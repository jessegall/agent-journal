<?php

declare(strict_types=1);

namespace App\Processes\Readers;

use App\Profiles\Data\ProfileDraftData;
use App\Profiles\Data\ProfileKey;
use App\Profiles\Models\ProfileDraft;
use App\Scripts\Contracts\ScriptChecker as ScriptCheckerContract;
use App\Scripts\Data\ScriptSource;

/**
 * Reads a profile's shared draft with what checking it finds now, the same for the editor, the CLI and MCP.
 */
final readonly class ProfileDraftReader
{
    public function __construct(private ScriptCheckerContract $checks) {}

    public function draft(ProfileKey $profile): ProfileDraftData
    {
        $draft = ProfileDraft::createForProfile($profile);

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
    public function checked(string $profile, int $revision, ScriptSource $source): ProfileDraftData
    {
        return ProfileDraftData::fromCheck($profile, $revision, $source, $this->checks->check($source));
    }
}
