<?php

declare(strict_types=1);

namespace Tests\Fixtures\SettingsPageLook;

use App\Engine\Data\PageComponentData;
use App\Http\Pages\Contracts\DomainSettingsBlock;

abstract class BoatsBlock implements DomainSettingsBlock
{
    public function component(): PageComponentData
    {
        return PageComponentData::ofPage(self::class, 'components/BoatsBlock');
    }
}
