<?php

declare(strict_types=1);

namespace App\Skills\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * A switched-off skill was switched on again: the profiles that have it give it to their agents again.
 */
final readonly class SkillEnabled implements SkillEvent
{
    use DefersUntilCommit;

    public function __construct(public string $skillKey) {}
}
