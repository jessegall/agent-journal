<?php

declare(strict_types=1);

namespace App\Http\Pages\Sharing\Partials;

use App\Http\Components\Component\Component;
use App\Http\Components\Component\NativeRenderer;
use App\Sharing\Data\ShareRuntimeData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[NativeRenderer]
final class Runtime extends Component
{
    protected const string RENDERER = 'sharing/pages/sharing/RuntimeSection';

    public function __construct(string $key, public readonly ShareRuntimeData $props)
    {
        parent::__construct($key);
    }
}
