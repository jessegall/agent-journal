<?php

declare(strict_types=1);

namespace Domain\Automation\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Automation\Contracts\AutomationContract;
use Domain\Automation\Data\ActionData;
use Domain\Automation\Data\CheckStateData;
use Domain\Automation\Data\TriggerData;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\Limit;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Support\ServiceUseBag;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Override;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * An automation as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class AutomationResource extends JournalResource implements AutomationContract
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  int  $number
     * @param  string  $title
     * @param  string  $place
     * @param  AutomationStatus  $status
     * @param  TriggerData  $trigger
     * @param  ActionData  $action
     * @param  Option<string>  $nextAt
     * @param  int  $version
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<string>  $slotAt
     * @param  Limit  $limit
     * @param  Option<string>  $lastRunAt
     * @param  int  $editedVersion
     * @param  int  $historyVersion
     * @param  array<string, array<string, mixed>>  $integrations
     * @param  Option<string>  $approvedAt
     * @param  bool  $isOffByUser
     * @param  Option<Collection<int, AutomationRunResource>>  $runs
     * @param  Option<Collection<int, AutomationRunResource>>  $runsWaiting
     * @param  bool  $permitsWork
     * @param  bool  $awaitsDecision
     * @param  Option<CheckStateData>  $checkState
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $title,
        public readonly string $place,
        public readonly AutomationStatus $status,
        public readonly TriggerData $trigger,
        public readonly ActionData $action,
        public readonly Option $nextAt,
        public readonly int $version,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $slotAt,
        public readonly Limit $limit,
        public readonly Option $lastRunAt,
        public readonly int $editedVersion,
        public readonly int $historyVersion,
        public readonly array $integrations,
        public readonly Option $approvedAt,
        public readonly bool $isOffByUser,
        #[RelatedResourceOf(AutomationRun::class)]
        public readonly Option $runs,
        #[RelatedResourceOf(AutomationRun::class)]
        public readonly Option $runsWaiting,
        public readonly bool $permitsWork = false,
        public readonly bool $awaitsDecision = false,
        public readonly Option $checkState = new None(),
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function allowances(): array
    {
        return new ServiceUseBag($this->integrations)->allowances();
    }
}
