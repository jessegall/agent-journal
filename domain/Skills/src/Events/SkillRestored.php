<?php

declare(strict_types=1);

namespace Domain\Skills\Events;

/**
 * A skill got the text of an earlier version again.
 */
final readonly class SkillRestored extends SkillUpdated {}
