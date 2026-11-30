<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks\Partials;

use App\Http\Components\Component\Component;
use App\Http\Components\Component\NativeRenderer;
use Domain\Tasks\Data\TaskProofsPartData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[NativeRenderer]
final class TaskProofsTab extends Component
{
    protected const string RENDERER = 'pages/tasks/TaskProofsTab';

    public function __construct(string $key, public readonly TaskProofsPartData $props)
    {
        parent::__construct($key);
    }
}
