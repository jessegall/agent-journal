<?php

declare(strict_types=1);

namespace App\Http\Components\Tabs;

use App\Http\Components\Layout\LayoutPartData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class LayoutTabs extends LayoutPartData
{
    protected const string RENDERER = 'components/Tabs/LayoutTabs';
}
