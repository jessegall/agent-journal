<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Support;

use App\Agents\Resources\ProfileResource;
use App\Deprecated\Skills\Enums\SkillAccess;

/** A startable profile and the skill access it overrides. 
 * @deprecated
 */
final readonly class SkillAccessesOfProfile
{
    /** @param array<string, SkillAccess> $accesses */
    public function __construct(public ProfileResource $profile, public array $accesses) {}
}
