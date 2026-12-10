<?php

declare(strict_types=1);

namespace Domain\Profiles\Events;

use App\Deprecated\Skills\Enums\SkillAccess;
use App\Deprecated\Skills\Events\SkillEvent;

/**
 * What a profile's agents get of a skill changed: none, access, or mandatory.
 *
 * @deprecated
 */
final readonly class ProfileSkillAccessChanged implements SkillEvent
{
    public function __construct(
        public string $profileId,
        public string $skillKey,
        public SkillAccess $access,
    ) {}
}
