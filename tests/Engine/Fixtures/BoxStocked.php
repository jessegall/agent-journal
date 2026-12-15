<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

/**
 * A box was made in the test domain.
 */
final readonly class BoxStocked implements BoxEvent
{
    public function __construct(public string $boxId, public string $label = '') {}
}
