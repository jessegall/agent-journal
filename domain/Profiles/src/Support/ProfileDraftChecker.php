<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Sessions\Support\StartProfileKey;
use Domain\Profiles\Data\ProfileDraftData;
use Domain\Scripts\Contracts\ScriptChecker as ScriptCheckerContract;
use Domain\Scripts\Data\ScriptSource;

/**
 * Reads a profile's shared draft with what checking it finds now, the same for the editor, the CLI and MCP.
 */
final readonly class ProfileDraftChecker
{
    public function __construct(
        private ScriptCheckerContract $checks,
    ) {}

    /**
     * Checks source that may not be saved yet, as the draft at the given revision and working version would hold it.
     */
    public function checked(
        StartProfileKey $profile,
        int $revision,
        ScriptSource $source,
        int $workingVersion = 0,
    ): ProfileDraftData {
        $check = $this->checks->check($source);

        return ProfileDraftData::fromCheck($profile, $revision, $source, $check, $workingVersion);
    }
}
