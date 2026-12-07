<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\SaveProfileDraft;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Sessions\Support\StartProfileKey;
use Domain\Profiles\Policies\ProfilePolicy;
use Domain\Profiles\ProfileCommand;
use Domain\Scripts\Data\ScriptSource;

/**
 * @extends ProfileCommand<int>
 */
#[HandledBy(SaveProfileDraftHandler::class)]
#[Authorize(ProfilePolicy::class, AccessType::Edit)]
final readonly class SaveProfileDraftCommand extends ProfileCommand
{
    public function __construct(
        public StartProfileKey $profile,
        public ScriptSource $source,
        public int $expectedRevision,
        public int|null $expectedWorkingVersion = null,
    ) {}
}
