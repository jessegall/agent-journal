<?php

declare(strict_types=1);

namespace Domain\Skills\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a change to a skill is refused.
 */
final class SkillRefused extends DomainRefusal
{
    /**
     * The refusal for a skill's name that is empty or too long.
     */
    public static function invalidName(string $value): self
    {
        return new self('skill.invalid_name', "A skill's name holds 1 to 120 characters, not \"{$value}\".", 'name');
    }
}
