<?php

declare(strict_types=1);

namespace App\Skills\Policies;

use App\Access\Contracts\Policy;
use App\Skills\Models\Skill;

/**
 * Who may act on Skill records: the grant decides.
 */
final readonly class SkillPolicy implements Policy
{
    public static function model(): string
    {
        return Skill::class;
    }
}
