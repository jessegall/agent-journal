<?php

declare(strict_types=1);

namespace Domain\Skills\Events;

/**
 * A draft was published, so everybody finds the skill.
 */
final readonly class SkillPublished extends SkillUpdated {}
