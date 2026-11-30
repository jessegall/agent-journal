<?php

declare(strict_types=1);

namespace App\Http\Pages\ProcessRuns\Partials;

use App\Http\Components\Component\Component;
use App\Http\Components\Component\NativeRenderer;
use App\Processes\Data\RunWindowData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[NativeRenderer]
final class RunView extends Component
{
    protected const string RENDERER = 'processes/pages/processes/RunView';

    public function __construct(string $key, public readonly RunWindowData $props)
    {
        parent::__construct($key);
    }
}
