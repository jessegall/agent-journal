<?php

declare(strict_types=1);

namespace App\Http\Components\Dialog;

use App\Http\Components\Layout\LayoutPartData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class LayoutDialog extends LayoutPartData
{
    protected const string RENDERER = 'components/Dialog/LayoutDialog';
}
