<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\RunOutcome;

use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Pages\PageObject;
use App\Deprecated\Http\Pages\RunOutcome\Resolvers\OutcomeRunIdDataResolver;
use App\Deprecated\Http\Pages\RunOutcome\Resolvers\RunOutcomeSummaryDataResolver;
use App\Deprecated\Processes\Data\RunOutcomeSummaryData;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A run's outcome where its notification leads: its safe summary, never a command, path, log or output; none once the
 * reader may no longer hear of it.
 *
 * @deprecated
 */
#[TypeScript]
final class RunOutcomePage extends PageObject
{
    public const string COMPONENT = 'processes/RunOutcome';

    public function __construct(
        #[Ulid]
        #[DataResolver(OutcomeRunIdDataResolver::class)]
        public readonly string $runId,
        #[DataResolver(RunOutcomeSummaryDataResolver::class)]
        public readonly ClosureLazy|RunOutcomeSummaryData|Optional $summary,
    ) {}

    public function title(): string
    {
        return 'Run outcome';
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
