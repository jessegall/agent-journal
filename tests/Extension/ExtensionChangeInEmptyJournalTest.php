<?php

declare(strict_types=1);

namespace Tests\Extension;

use Tests\Support\Attributes\WalkerTest;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * The same in a journal that holds nothing of the extension.
 */
#[WalkerTest]
#[TimeLimit(60, 'it calls an address with each of its inputs as two users')]
final class ExtensionChangeInEmptyJournalTest extends ExtensionChangeTest
{
    protected const bool IS_FULL = false;
}
