<?php

declare(strict_types=1);

namespace Tests\Fixtures\SettingsPageLook;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Layouts\Settings\SettingsPageLayout;

abstract class BoatsPage extends SettingsPageLayout
{
    protected function sectionContent(): Option
    {
        return new Some(PageComponentData::ofPage(self::class, 'components/Boats'));
    }
}
