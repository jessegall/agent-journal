<?php

declare(strict_types=1);

namespace Tests\Fixtures\SettingsPageLook;

use App\Engine\Data\PageComponentData;

/**
 * A card outside the settings, beside a PageLayout, whose look is its own.
 */
final class BoatsCard
{
    public function component(): PageComponentData
    {
        return PageComponentData::ofPage(self::class, 'components/BoatsCard');
    }
}
