<?php

declare(strict_types=1);

namespace Domain\Skills\Events;

/**
 * Raised when the parts of a shipped skill got other text.
 */
final readonly class SkillShippedPartsChanged extends SkillUpdated
{
}
