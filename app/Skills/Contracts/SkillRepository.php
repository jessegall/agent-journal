<?php

declare(strict_types=1);

namespace App\Skills\Contracts;

use App\Skills\Data\SkillEntry;
use App\Skills\Data\SkillKey;

/**
 * Reads the checked skill catalogue: every skill with its owner and rendered text.
 */
interface SkillRepository
{
    /**
     * @return list<SkillEntry>
     */
    public function all(): array;

    /**
     * The skill registered under the key.
     */
    public function find(SkillKey $key): SkillEntry;
}
