<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans\Partials;

use App\Http\Components\Component\Component;
use App\Http\Components\Component\NativeRenderer;
use Domain\Plans\Data\TaskPlanData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[NativeRenderer]
final class TaskPlan extends Component
{
    protected const string RENDERER = 'pages/plans/TaskPlanSection';

    public function __construct(string $key, public readonly TaskPlanData $props)
    {
        parent::__construct($key);
    }
}
