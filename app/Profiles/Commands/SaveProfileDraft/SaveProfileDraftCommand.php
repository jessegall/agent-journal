<?php

declare(strict_types=1);

namespace App\Profiles\Commands\SaveProfileDraft;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Profiles\Policies\ProfilePolicy;
use App\Profiles\ProfileCommand;
use App\Profiles\ProfileKey;
use Domain\Scripts\Data\ScriptSource;

/**
 * @extends ProfileCommand<int>
 */
#[Authorize(ProfilePolicy::class, AccessType::Edit)]
final readonly class SaveProfileDraftCommand extends ProfileCommand
{
    public function __construct(
        public ProfileKey $profile,
        public ScriptSource $source,
        public int $expectedRevision,
        public int|null $expectedWorkingVersion = null,
    ) {}
}
