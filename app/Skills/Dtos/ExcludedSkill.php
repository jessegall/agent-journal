<?php

declare(strict_types=1);

namespace App\Skills\Dtos;

use Spatie\LaravelData\Dto;

/**
 * A skill left out of a selection, with the safe reason code that left it out.
 *
 * @deprecated
 */
final class ExcludedSkill extends Dto
{
    public function __construct(
        public readonly SkillKey $key,
        public readonly string $reason,
    ) {}
}
