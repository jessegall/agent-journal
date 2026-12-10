<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageLayoutBase\Pages;

use App\Http\Layouts\Setups\SetupStepPageLayout;

/**
 * A setup step that extends the setup step base, as its layout asks.
 */
final class ConfiguredPage extends SetupStepPageLayout
{
    public function component(): string
    {
        return 'demo/Configured';
    }

    protected function title(): string
    {
        return 'Configured';
    }

    protected function line(): string
    {
        return 'Drawn by the setup step layout.';
    }
}
