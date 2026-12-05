<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageLayoutNames;

use Tests\Fixtures\PageLayoutNames\Layouts\DemoPageLayout;

/**
 * A layout named as one, but kept outside a Layouts folder.
 */
abstract class MisplacedPageLayout extends DemoPageLayout {}
