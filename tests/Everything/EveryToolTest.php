<?php

declare(strict_types=1);

namespace Tests\Everything;

use Tests\Everything\Calls\CallsEveryTool;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Calls every tool as the program of an agent does, and those only an owner may use as that owner, with each input its
 * schema gives, in a journal full of records.
 */
#[WalkerTest]
#[TimeLimit(60, 'it calls a tool with each of its inputs in a journal full of records')]
final class EveryToolTest extends FullDatabaseTestCase
{
    use CallsEveryTool;
}
