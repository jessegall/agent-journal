<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageLayoutNames;

use Tests\Fixtures\PageLayoutNames\Layouts\DemoPageLayout;

/**
 * An abstract page object whose name does not say it is a layout.
 */
abstract class DemoBasePage extends DemoPageLayout {}
