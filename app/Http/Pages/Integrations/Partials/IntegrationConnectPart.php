<?php

declare(strict_types=1);

namespace App\Http\Pages\Integrations\Partials;

use App\Connections\Data\IntegrationConnectPartData;
use App\Http\Components\Component\Component;
use App\Http\Components\Component\NativeRenderer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[NativeRenderer]
final class IntegrationConnectPart extends Component
{
    protected const string RENDERER = 'connections/pages/connections/IntegrationConnectPart';

    public function __construct(string $key, public readonly IntegrationConnectPartData $props)
    {
        parent::__construct($key);
    }
}
