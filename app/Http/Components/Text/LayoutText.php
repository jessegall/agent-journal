<?php

declare(strict_types=1);

namespace App\Http\Components\Text;

use App\Http\Components\Layout\LayoutPartData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class LayoutText extends LayoutPartData
{
    protected const string RENDERER = 'components/Text/LayoutText';
}
