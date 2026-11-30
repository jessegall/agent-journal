<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks\Partials;

use App\Http\Components\Component\Component;
use App\Http\Components\Component\NativeRenderer;
use Domain\Tasks\Data\TaskLogsPartData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[NativeRenderer]
final class TaskLogsTab extends Component
{
    protected const string RENDERER = 'pages/tasks/TaskLogsTab';

    public function __construct(string $key, public readonly TaskLogsPartData $props)
    {
        parent::__construct($key);
    }
}
