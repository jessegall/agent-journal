<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans\Partials;

use App\Http\Components\Component\Component;
use App\Http\Components\Component\NativeRenderer;
use Domain\Plans\Data\PlanReaderData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[NativeRenderer]
final class PlanWindow extends Component
{
    protected const string RENDERER = 'pages/plans/PlanWindow';

    public function __construct(string $key, public readonly PlanReaderData $props)
    {
        parent::__construct($key);
    }
}
