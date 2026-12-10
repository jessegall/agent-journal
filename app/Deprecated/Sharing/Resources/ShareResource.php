<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Resources;

use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Projects\Resources\ProjectResource;
use App\Deprecated\Records\Concerns\IncludesNumberFields;
use App\Deprecated\Records\Concerns\IncludesRecordMetadata;
use App\Deprecated\Records\Models\NumberGroup;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Records\RecordNumber;
use App\Deprecated\Records\Resources\NumberGroupResource;
use App\Deprecated\Sharing\Enums\ShareStatus;
use App\Deprecated\Sharing\Models\ShareGatewayConfiguration;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Sharing\Resources\ShareAuditResource;
use App\Deprecated\Sharing\Resources\ShareMemberResource;

/**
 * A share as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class ShareResource extends Resource
{
    use IncludesNumberFields;
    use IncludesRecordMetadata;

    /**
     * @param  Collection<int, ShareAuditResource>  $audits
     * @param  Collection<int, ShareAuditResource>  $auditsPastRetention
     * @param  RelatedResource<ShareGatewayConfigurationResource>  $enabledShareGatewayConfiguration
     * @param  Collection<int, ShareMemberResource>  $members
     * @param  RelatedResource<NumberGroupResource>  $numberGroup
     * @param  RelatedResource<ProjectResource>  $project
     * @param  RelatedResource<ShareGatewayConfigurationResource>  $shareGatewayConfiguration
     */
    public function __construct(
        #[Ulid]
        public readonly string|null $projectId,
        #[Hidden]
        public readonly RecordNumber $recordNumber,
        public readonly ShareStatus $status,
        public readonly string $rootType,
        #[Ulid]
        public readonly string $rootId,
        public readonly string|null $requesterType,
        #[Ulid]
        public readonly string|null $requesterId,
        #[Ulid]
        public readonly string|null $shareGatewayConfigurationId,
        public readonly int|null $configurationVersion,
        public readonly int $scopeVersion,
        public readonly CarbonImmutable $expiresAt,
        public readonly CarbonImmutable|null $terminalAt,
        public readonly int $prunedAllowedReads,
        #[MapInputName('pruned_denied_reads')]
        public readonly int $prunedRefusedReads,
        #[MapInputName('pruned_lifecycle_rows')]
        public readonly int $prunedLifecycleRecords,
        public readonly CarbonImmutable|null $lastPrunedAt,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
        #[DataCollectionOf(ShareAuditResource::class)]
        public readonly Collection $audits = new Collection(),
        #[DataCollectionOf(ShareAuditResource::class)]
        public readonly Collection $auditsPastRetention = new Collection(),
        #[RelatedResourceOf(ShareGatewayConfiguration::class)]
        public readonly RelatedResource $enabledShareGatewayConfiguration = new RelatedResource(),
        #[DataCollectionOf(ShareMemberResource::class)]
        public readonly Collection $members = new Collection(),
        #[RelatedResourceOf(NumberGroup::class)]
        public readonly RelatedResource $numberGroup = new RelatedResource(),
        #[RelatedResourceOf(Project::class)]
        public readonly RelatedResource $project = new RelatedResource(),
        #[RelatedResourceOf(ShareGatewayConfiguration::class)]
        public readonly RelatedResource $shareGatewayConfiguration = new RelatedResource(),
    ) {}
}
