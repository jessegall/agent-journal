<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks\Partials;

use App\Http\Components\Component\Component;
use App\Http\Components\Component\NativeRenderer;
use Domain\Tasks\Data\TaskWaitsPartData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[NativeRenderer]
final class TaskWaitsTab extends Component
{
    protected const string RENDERER = 'pages/tasks/TaskWaitsTab';

    public function __construct(string $key, public readonly TaskWaitsPartData $props)
    {
        parent::__construct($key);
    }
}
