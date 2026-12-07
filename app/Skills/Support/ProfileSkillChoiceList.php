<?php

declare(strict_types=1);

namespace App\Skills\Support;

use App\Profiles\Resources\ProfileResource;
use App\Skills\Enums\SkillAccess;
use App\Skills\Dtos\SkillKey;

/** A startable profile and the skill access it overrides. */
final readonly class ProfileSkillChoiceList
{
    /** @param array<string, SkillAccess> $accesses */
    public function __construct(public ProfileResource $profile, public array $accesses) {}

    public function accessTo(SkillKey $key): SkillAccess
    {
        return $this->accesses[$key->key] ?? SkillAccess::Access;
    }
}
