<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use Tests\Support\Attributes\WalkerTest;

/**
 * The lists of the pages of the plugins bring back only what a visit changes.
 */
#[WalkerTest]
final class PluginListVisitTest extends PageTestCase
{
    use MakesPluginPageRecords;
    use VisitsLists;
}
