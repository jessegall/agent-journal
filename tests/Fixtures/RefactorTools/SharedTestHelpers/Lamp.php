<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\SharedTestHelpers;

/**
 * What the tests of the example are about.
 */
final readonly class Lamp
{
    public function __construct(public string $name, public bool $isOn) {}
}
