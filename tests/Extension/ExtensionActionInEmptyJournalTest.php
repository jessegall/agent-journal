<?php

declare(strict_types=1);

namespace Tests\Extension;

use Tests\Support\Attributes\WalkerTest;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * The same in a journal that holds nothing of the extension.
 */
#[WalkerTest]
#[TimeLimit(60, 'it runs a command with each of its inputs as two users')]
final class ExtensionActionInEmptyJournalTest extends ExtensionActionTest
{
    protected const bool IS_FULL = false;
}
