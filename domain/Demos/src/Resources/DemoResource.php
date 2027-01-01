<?php

declare(strict_types=1);

namespace Domain\Demos\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Domain\Demos\Enums\DemoDataChoice;
use Domain\Demos\Enums\DemoFailure;
use Domain\Demos\Enums\DemoState;
use Domain\Demos\Enums\DemoStep;
use Domain\Demos\Enums\DemoStopReason;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A demo, as other code reads it.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class DemoResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $projectId
     * @param  string  $actorId
     * @param  Option<string>  $appContainerId
     * @param  Option<string>  $relayContainerId
     * @param  string  $commit
     * @param  string  $name
     * @param  string  $file
     * @param  string  $service
     * @param  int  $port
     * @param  DemoDataChoice  $data
     * @param  string  $slug
     * @param  string  $hostName
     * @param  DemoState  $state
     * @param  DemoStep  $step
     * @param  int  $runNumber
     * @param  Option<DemoStopReason>  $stopReason
     * @param  Option<DemoFailure>  $failure
     * @param  Option<string>  $failureDetail
     * @param  Option<CarbonImmutable>  $startedAt
     * @param  Option<CarbonImmutable>  $lastActivityAt
     * @param  Option<CarbonImmutable>  $deadlineAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  int  $sourceBytes
     */
    public function __construct(
        public readonly string $id,
        public readonly string $projectId,
        public readonly string $actorId,
        public readonly Option $appContainerId,
        public readonly Option $relayContainerId,
        public readonly string $commit,
        public readonly string $name,
        public readonly string $file,
        public readonly string $service,
        public readonly int $port,
        public readonly DemoDataChoice $data,
        public readonly string $slug,
        public readonly string $hostName,
        public readonly DemoState $state,
        public readonly DemoStep $step,
        public readonly int $runNumber,
        public readonly Option $stopReason,
        public readonly Option $failure,
        public readonly Option $failureDetail,
        public readonly Option $startedAt,
        public readonly Option $lastActivityAt,
        public readonly Option $deadlineAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly int $sourceBytes,
    ) {}
}
