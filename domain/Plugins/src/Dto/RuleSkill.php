<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

/**
 * The skill that teaches how a finding of a rule is repaired: the name an agent loads it by, and its title.
 */
final readonly class RuleSkill
{
    public function __construct(public string $key, public string $title) {}
}
