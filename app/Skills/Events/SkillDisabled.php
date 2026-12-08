<?php

declare(strict_types=1);

namespace App\Skills\Events;

/**
 * A skill was switched off for the whole journal: no agent is given it from now on, though it still shows.
 */
final readonly class SkillDisabled implements SkillEvent
{
    public function __construct(public string $skillKey) {}
}
