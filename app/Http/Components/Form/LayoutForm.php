<?php

declare(strict_types=1);

namespace App\Http\Components\Form;

use App\Http\Components\Layout\LayoutPartData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class LayoutForm extends LayoutPartData
{
    protected const string RENDERER = 'components/Form/LayoutForm';
}
