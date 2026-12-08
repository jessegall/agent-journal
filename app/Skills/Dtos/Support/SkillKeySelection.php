<?php

declare(strict_types=1);

namespace App\Skills\Dtos\Support;

use App\Skills\Dtos\SkillKey;

/**
 * The skill a caller asks for, by its key.
 */
final readonly class SkillKeySelection
{
    public function __construct(public SkillKey $key) {}
}
