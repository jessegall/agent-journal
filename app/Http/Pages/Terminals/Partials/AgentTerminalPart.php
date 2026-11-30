<?php

declare(strict_types=1);

namespace App\Http\Pages\Terminals\Partials;

use App\Http\Components\Component\Component;
use App\Http\Components\Component\NativeRenderer;
use App\Terminals\Data\TerminalWindowData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[NativeRenderer]
final class AgentTerminalPart extends Component
{
    protected const string RENDERER = 'web/pages/web/AgentTerminalPart';

    public function __construct(string $key, public readonly TerminalWindowData $props)
    {
        parent::__construct($key);
    }
}
