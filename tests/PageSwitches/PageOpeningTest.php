<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use Tests\Support\Attributes\WalkerTest;

/**
 * A dialog, a floating card and a menu of the pages of the journal itself bring only their own content.
 */
#[WalkerTest]
final class PageOpeningTest extends PageTestCase
{
    use MakesPageRecords;
    use OpensOverPages;

    /**
     * What the pages here have to open.
     */
    private const array OPENED_HERE = ['cardContents', 'dialog', 'menuReply'];
}
