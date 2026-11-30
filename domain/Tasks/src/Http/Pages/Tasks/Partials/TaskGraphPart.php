<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks\Partials;

use App\Http\Components\Component\Component;
use App\Http\Components\Component\NativeRenderer;
use Domain\Tasks\Data\TaskGraph;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[NativeRenderer]
final class TaskGraphPart extends Component
{
    protected const string RENDERER = 'pages/tasks/TaskGraph';

    public function __construct(string $key, public readonly TaskGraph $props)
    {
        parent::__construct($key);
    }
}
