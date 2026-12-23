<?php

declare(strict_types=1);

namespace Domain\Projects\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Projects\Data\TransferChangeData;
use Domain\Projects\Data\TransferPreviewData;
use Domain\Projects\Enums\ProjectTransferStatus;
use Domain\Projects\Enums\TransferDirection;
use Domain\Projects\Models\Project;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * One transfer of files between a project's linked machine and the journal: which way and how far it is.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class ProjectTransferResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $projectId
     * @param  Option<string>  $operationId
     * @param  TransferDirection  $direction
     * @param  ProjectTransferStatus  $status
     * @param  string  $machineList
     * @param  string  $machineListDigest
     * @param  Option<string>  $serverListDigest
     * @param  Option<string>  $base
     * @param  bool  $includesHistory
     * @param  Option<TransferPreviewData>  $preview
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  list<string>  $chosenPaths
     * @param  bool  $isSeparateCopy
     * @param  list<string>  $leftPaths
     * @param  Option<ProjectResource>  $root
     */
    public function __construct(
        public readonly string $id,
        public readonly string $projectId,
        public readonly Option $operationId,
        public readonly TransferDirection $direction,
        public readonly ProjectTransferStatus $status,
        public readonly string $machineList,
        public readonly string $machineListDigest,
        public readonly Option $serverListDigest,
        public readonly Option $base,
        public readonly bool $includesHistory,
        public readonly Option $preview,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly array $chosenPaths,
        public readonly bool $isSeparateCopy,
        public readonly array $leftPaths,
        #[RelatedResourceOf(Project::class)]
        public readonly Option $root,
    ) {}

    /**
     * The changes in the transfer's direction, once a preview exists.
     *
     * @return list<TransferChangeData>
     */
    public function previewedChanges(): array
    {
        return $this->preview
            ->map(fn (TransferPreviewData $preview): array => $preview->changesToward($this->direction))
            ->getOrElse([]);
    }

    /**
     * The paths the transfer moves with its current choices.
     *
     * @return list<string>
     */
    public function selectedPaths(): array
    {
        return TransferPreviewData::selectedPaths($this->chosenPaths, $this->direction, $this->preview);
    }
}
