<?php

declare(strict_types=1);

namespace App\Skills\Events;

/**
 * A requested refresh of the shipped skills was published.
 *
 * @deprecated
 */
final readonly class SkillRefreshPublished implements SkillEvent
{
    public function __construct(public string $requestId) {}
}
