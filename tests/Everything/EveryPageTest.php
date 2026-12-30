<?php

declare(strict_types=1);

namespace Tests\Everything;

use Tests\Everything\Calls\OpensEveryPage;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Opens every address of the journal that only reads, in a journal full of records, with the values a page reads later.
 */
#[WalkerTest]
#[TimeLimit(30, 'it opens a page of a journal full of records, with each value it reads later')]
final class EveryPageTest extends FullDatabaseTestCase
{
    use OpensEveryPage;
}
