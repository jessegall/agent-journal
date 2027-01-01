<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use Tests\PageActions\PressesPageActions;
use Tests\Support\Attributes\WalkerTest;

/**
 * Every page of the plugins, and the page a plugin has in a project, opened from the others.
 */
#[WalkerTest]
final class PluginPageSwitchTest extends PageSwitchTestCase
{
    use MakesPluginPageRecords;
    use OpensSecondRecords;
    use PressesPageActions;
}
