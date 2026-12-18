<?php

declare(strict_types=1);

namespace Domain\Projects\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Projects\Data\TransferPreviewData;
use Domain\Projects\Enums\ProjectTransferStatus;
use Domain\Projects\Enums\TransferDirection;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * One transfer of files between a project's linked machine and the journal: which way and how far it is.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ProjectTransferResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $projectId
     * @param  TransferDirection  $direction
     * @param  ProjectTransferStatus  $status
     * @param  string  $machineList
     * @param  string  $machineListDigest
     * @param  bool  $includesHistory
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  list<string>  $chosenPaths
     * @param  bool  $isSeparateCopy
     * @param  list<string>  $leftPaths
     * @param  Option<string>  $serverListDigest
     * @param  Option<string>  $base
     * @param  Option<TransferPreviewData>  $preview
     * @param  Option<string>  $operationId
     * @param  Option<ProjectResource>  $root
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $projectId,
        public readonly TransferDirection $direction,
        public readonly ProjectTransferStatus $status,
        public readonly string $machineList,
        public readonly string $machineListDigest,
        public readonly bool $includesHistory,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly array $chosenPaths,
        public readonly bool $isSeparateCopy,
        public readonly array $leftPaths,
        public readonly Option $serverListDigest = new None(),
        public readonly Option $base = new None(),
        public readonly Option $preview = new None(),
        public readonly Option $operationId = new None(),
        public readonly Option $root = new None(),
    ) {}
}
