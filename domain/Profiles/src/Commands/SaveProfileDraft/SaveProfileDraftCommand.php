<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\SaveProfileDraft;

use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\ProfileCommand;
use Domain\Scripts\Data\ScriptSource;

/**
 * @extends ProfileCommand<int>
 *
 * @deprecated
 */
final readonly class SaveProfileDraftCommand extends ProfileCommand
{
    public function __construct(
        public StartProfileKey $profile,
        public ScriptSource $source,
        public int $expectedRevision,
        public int|null $expectedWorkingVersion = null,
    ) {}
}
