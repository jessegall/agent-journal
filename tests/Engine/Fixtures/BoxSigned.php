<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

/**
 * An actor signed for a box; only that actor's stack hears it.
 */
final readonly class BoxSigned implements BoxEvent
{
    public function __construct(public string $signerId) {}
}
