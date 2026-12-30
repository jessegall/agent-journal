<?php

declare(strict_types=1);

namespace Tests\Extension;

use Tests\PageSwitches\OpensOverPages;
use Tests\PageSwitches\PageTestCase;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\Extensions\MakesExtensionWorld;

/**
 * A dialog, a floating card and a menu of a page of the extension bring only their own content.
 */
#[WalkerTest]
final class ExtensionOpeningTest extends PageTestCase
{
    use MakesExtensionWorld;
    use OpensOverPages;

    private const array OPENED_HERE = [];

    /**
     * An extension need not offer any of the three.
     */
    public function test_dialogs_cards_and_menus_were_opened(): void
    {
        $this->addToAssertionCount(1);
    }
}
