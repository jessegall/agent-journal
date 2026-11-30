<?php

declare(strict_types=1);

namespace App\Http\Pages\Runtimes\Partials;

use App\Http\Components\Component\Component;
use App\Http\Components\Component\NativeRenderer;
use App\Processes\Data\RecoveryRefusalPartData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[NativeRenderer]
final class RuntimeRefusal extends Component
{
    protected const string RENDERER = 'web/pages/web/RuntimeRefusal';

    public function __construct(string $key, public readonly RecoveryRefusalPartData $props)
    {
        parent::__construct($key);
    }
}
