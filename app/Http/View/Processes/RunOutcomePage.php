<?php

declare(strict_types=1);

namespace App\Http\View\Processes;

use App\Processes\Data\RunOutcomeSummaryData;
use App\Processes\Resolvers\Support\RunOutcomeSummaries;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A run's outcome where its notification leads: its safe summary, never a command, path, log or output; none once the
 * reader may no longer hear of it.
 */
#[TypeScript]
final class RunOutcomePage extends Data
{
    public readonly Lazy|RunOutcomeSummaryData|null $summary;

    public function __construct(
        // ----------[ Dependencies ]----------

        #[Hidden, FromContainer(RunOutcomeSummaries::class)]
        public readonly RunOutcomeSummaries $summaries,

        // ----------[ Input ]----------

        public readonly string $runId,
    ) {
        $this->summary = Lazy::closure(fn () => $this->summaries->summaryOf($this->runId)->getOrElse(null));
    }
}
