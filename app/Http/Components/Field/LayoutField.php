<?php

declare(strict_types=1);

namespace App\Http\Components\Field;

use App\Http\Components\Layout\LayoutPartData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class LayoutField extends LayoutPartData
{
    protected const string RENDERER = 'components/Field/LayoutField';
}
