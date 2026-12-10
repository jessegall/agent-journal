<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Events;

use App\Deprecated\Skills\Events\SkillEvent;
/**
 * A requested refresh of the shipped skills was published.
 *
 * @deprecated
 */
final readonly class SkillRefreshPublished implements SkillEvent
{
    public function __construct(public string $requestId) {}
}
