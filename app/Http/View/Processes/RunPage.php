<?php

declare(strict_types=1);

namespace App\Http\View\Processes;

use App\Http\Pages\Attributes\Resolver;
use App\Processes\Data\RunWindowData;
use App\Processes\Resolvers\RunPageRunIdResolver;
use App\Processes\Resolvers\RunWindowResolver;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One process run of the current project: its live snapshot, the tail of every stream of every part and the problems
 * of each part's latest assessment; none when the viewer cannot see the run.
 */
#[TypeScript]
final class RunPage extends Data
{
    public function __construct(
        #[Ulid]
        #[Resolver(RunPageRunIdResolver::class)]
        public readonly string $runId,
        #[Resolver(RunWindowResolver::class)]
        public readonly RunWindowData|null $run,
    ) {}
    public function title(): string
    {
        return "Run {$this->runId}";
    }
}
