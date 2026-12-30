<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use Tests\Support\Attributes\WalkerTest;

/**
 * The lists of the pages of the integrations bring back only what a visit changes.
 */
#[WalkerTest]
final class IntegrationListVisitTest extends PageTestCase
{
    use MakesIntegrationPageRecords;
    use VisitsLists;
}
