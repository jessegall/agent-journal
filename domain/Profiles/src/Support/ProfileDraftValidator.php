<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Data\ProfileDraftData;
use Domain\Scripts\Contracts\ScriptValidator as ScriptValidatorContract;
use Domain\Scripts\Data\ScriptSource;

/**
 * Reads a profile's shared draft with what checking it finds now, the same for the editor, the CLI and MCP.
 *
 * @deprecated
 */
final readonly class ProfileDraftValidator
{
    public function __construct(
        private ScriptValidatorContract $validations,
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
        $validation = $this->validations->validate($source);

        return ProfileDraftData::fromValidation($profile, $revision, $source, $validation, $workingVersion);
    }
}
