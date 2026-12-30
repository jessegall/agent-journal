<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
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
     * @param  Option<string>  $detail
     * @param  list<string>  $steps  the names of the steps in order
     * @param  int  $stepNumber  the step in hand, counting from 1; 0 when the update is not working
     * @param  Option<string>  $stepLabel  what runs now, such as Building
     * @param  Option<string>  $startedAt  when the step began, as an ISO 8601 time, for the time it has taken
     * @param  Option<PageActionData>  $logAction  shows the updater's log; only for a failed update
     * @param  Option<PageActionData>  $action  cancels what works or tries what failed again; none for an update
     * @param  string  $reloadLabel
     * @param  string  $closeLabel
     * @param  Option<string>  $heartbeatAt  when the updater last wrote, as an ISO 8601 time; only while it works
     * @param  Option<string>  $silentLabel  the line for an updater that wrote nothing for a minute
     */
    public function __construct(
        public readonly UpdateBarStatus $status,
        public readonly string $headline,
        public readonly Option $detail,
        public readonly array $steps,
        public readonly int $stepNumber,
        public readonly Option $stepLabel,
        public readonly Option $startedAt,
        public readonly Option $logAction,
        public readonly Option $action,
        public readonly string $reloadLabel,
        public readonly string $closeLabel,
        public readonly Option $heartbeatAt = new None(),
        public readonly Option $silentLabel = new None(),
    ) {}
}
