<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans\Partials;

use App\Http\Components\Component\Component;
use App\Http\Components\Component\NativeRenderer;
use Domain\Plans\Data\PhaseTasksPartData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[NativeRenderer]
final class PhaseTasksPart extends Component
{
    protected const string RENDERER = 'pages/plans/PhaseTasksPart';

    public function __construct(string $key, public readonly PhaseTasksPartData $props)
    {
        parent::__construct($key);
    }
}
