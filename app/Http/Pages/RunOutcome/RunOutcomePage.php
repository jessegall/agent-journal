<?php

declare(strict_types=1);

namespace App\Http\Pages\RunOutcome;

use App\Http\Pages\Attributes\Resolver;
use App\Processes\Data\RunOutcomeSummaryData;
use App\Http\Pages\RunOutcome\Resolvers\OutcomeRunIdResolver;
use App\Http\Pages\RunOutcome\Resolvers\RunOutcomeSummaryResolver;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A run's outcome where its notification leads: its safe summary, never a command, path, log or output; none once the
 * reader may no longer hear of it.
 */
#[TypeScript]
final class RunOutcomePage extends Data
{
    public function __construct(
        #[Ulid]
        #[Resolver(OutcomeRunIdResolver::class)]
        public readonly string $runId,
        #[Resolver(RunOutcomeSummaryResolver::class)]
        public readonly RunOutcomeSummaryData|null $summary,
    ) {}
    public function title(): string
    {
        return 'Run outcome';
    }
}
