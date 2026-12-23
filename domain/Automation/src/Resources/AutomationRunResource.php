<?php

declare(strict_types=1);

namespace Domain\Automation\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Domain\Automation\Contracts\AutomationRunContract;
use Domain\Automation\Enums\RunCause;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Models\Automation;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A run of an automation as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class AutomationRunResource extends JournalResource implements AutomationRunContract
{
    /**
     * @param  string  $id
     * @param  string  $automationId
     * @param  string  $occurrence
     * @param  int  $version
     * @param  RunStatus  $status
     * @param  CarbonImmutable  $scheduledAt
     * @param  Option<string>  $receipt
     * @param  Option<string>  $reason
     * @param  Option<string>  $finishedAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  int  $times
     * @param  Option<string>  $scheduledUntil
     * @param  RunCause  $cause
     * @param  Option<string>  $actionKey
     * @param  Option<AutomationResource>  $automation
     */
    public function __construct(
        public readonly string $id,
        public readonly string $automationId,
        public readonly string $occurrence,
        public readonly int $version,
        public readonly RunStatus $status,
        public readonly CarbonImmutable $scheduledAt,
        public readonly Option $receipt,
        public readonly Option $reason,
        public readonly Option $finishedAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly int $times,
        public readonly Option $scheduledUntil,
        public readonly RunCause $cause,
        public readonly Option $actionKey,
        #[RelatedResourceOf(Automation::class)]
        public readonly Option $automation,
    ) {}
}
