<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Run;

use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Pages\PageObject;
use App\Deprecated\Http\Pages\Run\Resolvers\RunPageRunIdDataResolver;
use App\Deprecated\Http\Pages\Run\Resolvers\RunWindowDataResolver;
use App\Deprecated\Processes\Data\RunWindowData;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One process run of the current project: its live snapshot, the tail of every stream of every part and the problems
 * of each part's latest assessment; none when the viewer cannot see the run.
 *
 * @deprecated
 */
#[TypeScript]
final class RunPage extends PageObject
{
    public const string COMPONENT = 'processes/Run';

    public function __construct(
        #[Ulid]
        #[DataResolver(RunPageRunIdDataResolver::class)]
        public readonly string $runId,
        #[DataResolver(RunWindowDataResolver::class)]
        public readonly ClosureLazy|RunWindowData|Optional $run,
    ) {}

    public function title(): string
    {
        return "Run {$this->runId}";
    }

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function tabTitle(): string
    {
        return $this->title();
    }
}
