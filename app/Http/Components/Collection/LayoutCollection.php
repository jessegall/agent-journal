<?php

declare(strict_types=1);

namespace App\Http\Components\Collection;

use App\Http\Components\Layout\LayoutPartData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class LayoutCollection extends LayoutPartData
{
    protected const string RENDERER = 'components/Collection/LayoutCollection';
}
