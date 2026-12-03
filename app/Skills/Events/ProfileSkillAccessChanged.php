<?php

declare(strict_types=1);

namespace App\Skills\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Skills\Enums\SkillAccess;

/**
 * What a profile's agents get of a skill changed: none, access, or mandatory.
 */
final readonly class ProfileSkillAccessChanged implements SkillEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $profileId,
        public string $skillKey,
        public SkillAccess $access,
    ) {}
}
