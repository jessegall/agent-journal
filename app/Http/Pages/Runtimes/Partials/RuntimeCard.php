<?php

declare(strict_types=1);

namespace App\Http\Pages\Runtimes\Partials;

use App\Http\Components\Component\Component;
use App\Http\Components\Component\NativeRenderer;
use App\Processes\Data\RuntimeEntryData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[NativeRenderer]
final class RuntimeCard extends Component
{
    protected const string RENDERER = 'web/pages/web/RuntimeCard';

    public function __construct(string $key, public readonly RuntimeEntryData $props)
    {
        parent::__construct($key);
    }
}
