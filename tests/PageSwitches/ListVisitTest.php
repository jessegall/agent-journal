<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use Tests\Support\Attributes\WalkerTest;

/**
 * The lists of the pages of the journal itself bring back only what a visit changes.
 */
#[WalkerTest]
final class ListVisitTest extends PageTestCase
{
    use MakesPageRecords;
    use VisitsLists;
}
