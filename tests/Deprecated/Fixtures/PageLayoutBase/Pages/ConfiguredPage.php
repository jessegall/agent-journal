<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageLayoutBase\Pages;

use App\Http\Layouts\ListPageLayout;

/**
 * A list page that extends the list page base, as its layout asks.
 */
abstract class ConfiguredPage extends ListPageLayout
{
    public function component(): string
    {
        return 'demo/Configured';
    }

    protected function title(): string
    {
        return 'Configured';
    }
}
