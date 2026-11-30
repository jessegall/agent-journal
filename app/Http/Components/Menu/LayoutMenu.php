<?php

declare(strict_types=1);

namespace App\Http\Components\Menu;

use App\Http\Components\Layout\LayoutPartData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class LayoutMenu extends LayoutPartData
{
    protected const string RENDERER = 'components/Menu/LayoutMenu';
}
