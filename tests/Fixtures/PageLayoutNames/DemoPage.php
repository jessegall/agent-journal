<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageLayoutNames;

/**
 * A page object that is not abstract, which may have any page name.
 */
final class DemoPage extends DemoBasePage
{
    public function component(): string
    {
        return 'demo/Page';
    }
}
