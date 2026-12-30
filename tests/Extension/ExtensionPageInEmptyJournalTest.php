<?php

declare(strict_types=1);

namespace Tests\Extension;

use Tests\Support\Attributes\WalkerTest;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * The same in a journal that holds nothing of the extension.
 */
#[WalkerTest]
#[TimeLimit(30, 'it opens a page as three viewers, with each value it reads later')]
final class ExtensionPageInEmptyJournalTest extends ExtensionPageTest
{
    protected const bool IS_FULL = false;
}
