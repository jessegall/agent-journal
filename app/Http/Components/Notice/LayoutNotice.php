<?php

declare(strict_types=1);

namespace App\Http\Components\Notice;

use App\Http\Components\Layout\LayoutPartData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class LayoutNotice extends LayoutPartData
{
    protected const string RENDERER = 'components/Notice/LayoutNotice';
}
