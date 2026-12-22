<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

/**
 * A box of the test domain was opened.
 */
final readonly class BoxOpened implements BoxContentEvent
{
    public function __construct(public string $boxId) {}
}
