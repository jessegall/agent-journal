<?php

declare(strict_types=1);

namespace App\Http\Pages\Sharing\Partials;

use App\Http\Components\Component\Component;
use App\Http\Components\Component\NativeRenderer;
use App\Sharing\Data\GatewayConfigurePartData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[NativeRenderer]
final class GatewayConfigureForm extends Component
{
    protected const string RENDERER = 'sharing/pages/sharing/GatewayConfigureForm';

    public function __construct(string $key, public readonly GatewayConfigurePartData $props)
    {
        parent::__construct($key);
    }
}
