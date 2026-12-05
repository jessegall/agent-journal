<?php

declare(strict_types=1);

namespace App\Http\Pages\RunOutcome;

use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\PageObject;
use App\Http\Pages\RunOutcome\Resolvers\OutcomeRunIdResolver;
use App\Http\Pages\RunOutcome\Resolvers\RunOutcomeSummaryResolver;
use App\Processes\Data\RunOutcomeSummaryData;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A run's outcome where its notification leads: its safe summary, never a command, path, log or output; none once the
 * reader may no longer hear of it.
 */
#[TypeScript]
final class RunOutcomePage extends PageObject
{
    public const string COMPONENT = 'processes/RunOutcome';

    public function __construct(
        #[Ulid]
        #[Resolver(OutcomeRunIdResolver::class)]
        public readonly string $runId,
        #[Resolver(RunOutcomeSummaryResolver::class)]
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
