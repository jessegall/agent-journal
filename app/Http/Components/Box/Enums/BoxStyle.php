<?php

declare(strict_types=1);

namespace App\Http\Components\Box\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum BoxStyle: string
{
    case Stack = 'stack';
    case Row = 'row';
    case Section = 'section';
    case Card = 'card';
    case Panel = 'panel';
    case Header = 'header';
    case Group = 'group';
    case Divider = 'divider';
    case Bullets = 'bullets';
    case Split = 'split';
    case Bar = 'bar';
    case Reader = 'reader';
    case SettingsPage = 'settings-page';
    case Settings = 'settings';
    case SettingsGroup = 'settings-group';
    case Setting = 'setting';
    case SettingBlock = 'setting-block';
    case SettingsFooter = 'settings-footer';
    case PageHead = 'page-head';
    case Page = 'page';
    case PageList = 'page-list';
    case PageEmpty = 'page-empty';
    case PageBody = 'page-body';
    case Full = 'full';
}
