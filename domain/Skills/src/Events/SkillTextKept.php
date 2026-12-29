<?php

declare(strict_types=1);

namespace Domain\Skills\Events;

/**
 * Raised when a user keeps their own text of a shipped skill.
 */
final readonly class SkillTextKept extends SkillUpdated
{
}
