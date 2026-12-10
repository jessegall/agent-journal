<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Contracts;

use App\Deprecated\Skills\Dtos\SkillEntry;
use App\Deprecated\Skills\Dtos\SkillKey;

/**
 * Reads the checked skill catalogue: every skill with its owner and rendered text.
 *
 * @deprecated
 */
interface SkillCatalogue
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
