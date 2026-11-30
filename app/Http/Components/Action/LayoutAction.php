<?php

declare(strict_types=1);

namespace App\Http\Components\Action;

use App\Http\Components\Layout\LayoutPartData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class LayoutAction extends LayoutPartData
{
    protected const string RENDERER = 'components/Action/LayoutAction';
}
