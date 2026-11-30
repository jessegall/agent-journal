<?php

declare(strict_types=1);

namespace App\Http\Pages\Requests\Partials;

use App\Data\Pages\RequestWindowData;
use App\Http\Components\Component\Component;
use App\Http\Components\Component\NativeRenderer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[NativeRenderer]
final class RequestWindow extends Component
{
    protected const string RENDERER = 'processes/pages/processes/RequestWindow';

    public function __construct(string $key, public readonly RequestWindowData $props)
    {
        parent::__construct($key);
    }
}
