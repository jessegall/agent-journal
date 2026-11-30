<?php

declare(strict_types=1);

namespace App\Http\Pages\Connections\Partials;

use App\Connections\Data\ConnectProjectWindowData;
use App\Http\Components\Component\Component;
use App\Http\Components\Component\NativeRenderer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[NativeRenderer]
final class ConnectedProjectsPart extends Component
{
    protected const string RENDERER = 'connections/pages/connections/ConnectedProjectsPart';

    public function __construct(string $key, public readonly ConnectProjectWindowData $props)
    {
        parent::__construct($key);
    }
}
