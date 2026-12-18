<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Engine\Updates\Enums\UpdateBarStatus;
use App\Http\Data\Builders\UpdateBarDataBuilder;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The bar above the settings that says an update works, is done or failed, with the step it is in.
 */
#[Buildable]
#[TypeScript]
final class UpdateBarData extends JournalData
{
    use UpdateBarDataBuilder;

    /**
     * @param  UpdateBarStatus  $status
     * @param  string  $headline
     * @param  string|null  $detail
     * @param  list<string>  $steps  the names of the steps in order
     * @param  int  $stepNumber  the step in hand, counting from 1; 0 when the update is not working
     * @param  string|null  $stepLabel  where the update stands, such as Step 2 of 3, install
     * @param  string|null  $startedAt  when the update started, as an ISO 8601 time, for the time it has taken
     * @param  string|null  $logHref  the page that holds the updater's log; only for a failed update
     * @param  string  $logLabel
     * @param  string  $doneNote
     * @param  string  $closeLabel
     */
    public function __construct(
        public readonly UpdateBarStatus $status,
        public readonly string $headline,
        public readonly string|null $detail,
        public readonly array $steps,
        public readonly int $stepNumber,
        public readonly string|null $stepLabel,
        public readonly string|null $startedAt,
        public readonly string|null $logHref,
        public readonly string $logLabel,
        public readonly string $doneNote,
        public readonly string $closeLabel,
    ) {}
}
