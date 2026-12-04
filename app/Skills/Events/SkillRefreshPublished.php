<?php

declare(strict_types=1);

namespace App\Skills\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * A requested refresh of the shipped skills was published.
 */
final readonly class SkillRefreshPublished implements SkillEvent
{
    use DefersUntilCommit;

    public function __construct(public string $requestId) {}
}
