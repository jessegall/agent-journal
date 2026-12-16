<?php

declare(strict_types=1);

namespace Tests\Fixtures\ToolData;

/**
 * A note a helper drafted.
 */
final readonly class NoteDraftData
{
    public function __construct(public string $text, public int $version) {}
}
