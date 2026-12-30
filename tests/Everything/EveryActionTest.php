<?php

declare(strict_types=1);

namespace Tests\Everything;

use Tests\Everything\Calls\RunsEveryAction;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Runs every command a page may run, with each input its own rules give, in a journal full of records.
 */
#[WalkerTest]
#[TimeLimit(60, 'it runs a command with each of its inputs in a journal full of records')]
final class EveryActionTest extends FullDatabaseTestCase
{
    use RunsEveryAction;
}
