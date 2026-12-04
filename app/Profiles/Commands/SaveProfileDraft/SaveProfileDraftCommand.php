<?php

declare(strict_types=1);

namespace App\Profiles\Commands\SaveProfileDraft;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use App\Profiles\Data\ProfileKey;
use App\Profiles\Policies\ProfileDraftPolicy;
use App\Scripts\Data\ScriptSource;

/**
 * @extends Command<int>
 */
#[Authorize(ProfileDraftPolicy::class, AccessType::Edit)]
final readonly class SaveProfileDraftCommand extends Command
{
    public function __construct(
        public ProfileKey $profile,
        public int $expectedRevision,
        public ScriptSource $source,
        public int|null $expectedWorkingVersion = null,
    ) {}
}
