<?php

declare(strict_types=1);

namespace Tests\Everything;

use Tests\Everything\Calls\ChangesEveryAddress;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Calls every address that changes something, with each input the rules of its form give, in a journal full of records.
 */
#[WalkerTest]
#[TimeLimit(60, 'it calls an address with each of its inputs in a journal full of records')]
final class EveryChangeTest extends FullDatabaseTestCase
{
    use ChangesEveryAddress;
}
