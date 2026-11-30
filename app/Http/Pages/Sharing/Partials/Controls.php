<?php

declare(strict_types=1);

namespace App\Http\Pages\Sharing\Partials;

use App\Http\Components\Component\Component;
use App\Http\Components\Component\NativeRenderer;
use App\Sharing\Data\ShareControlsPartData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[NativeRenderer]
final class Controls extends Component
{
    protected const string RENDERER = 'sharing/pages/sharing/ShareControls';

    public function __construct(string $key, public readonly ShareControlsPartData $props)
    {
        parent::__construct($key);
    }
}
