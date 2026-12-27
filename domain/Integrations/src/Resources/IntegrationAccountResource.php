<?php

declare(strict_types=1);

namespace Domain\Integrations\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Enums\IntegrationAccountStatus;
use Domain\Integrations\Enums\KeyScope;
use Domain\Integrations\Enums\UpdateUse;
use Domain\Integrations\Models\DescribedService;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Models\ServiceIcon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * An integration account as it is sent out; the sealed token's reference is never part of it. While the account waits
 * it carries the line that connects it.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class IntegrationAccountResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  Option<string>  $remoteId
     * @param  string  $ownerActorId
     * @param  Option<string>  $serviceIconId
     * @param  int  $number
     * @param  string  $provider
     * @param  IntegrationAccountStatus  $status
     * @param  Option<string>  $codeDigest
     * @param  Carbon  $codeExpiresAt
     * @param  Option<string>  $login
     * @param  Option<string>  $secretReference
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<string>  $connectionHash
     * @param  Option<string>  $readsHash
     * @param  Option<string>  $name
     * @param  Option<string>  $signInRefusedAt
     * @param  Option<string>  $keyToken
     * @param  ChatAccountAccess  $newChats
     * @param  Option<string>  $server
     * @param  UpdateUse  $updateUse
     * @param  Option<string>  $keyEndsOn
     * @param  Option<string>  $keyEndNotedFor
     * @param  Option<KeyScope>  $keyScope
     * @param  Option<string>  $iconSoughtAt
     * @param  Option<string>  $connectCommand
     * @param  string  $recipientName
     * @param  string  $serviceName
     * @param  Option<DescribedServiceResource>  $describedService
     * @param  Collection<int, RepositoryImportResource>  $imports
     * @param  Collection<int, RepositoryImportResource>  $newestImports
     * @param  Option<ServiceIconResource>  $serviceIcon
     * @param  Collection<int, RepositoryImportResource>  $waitingImports
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly Option $remoteId,
        public readonly string $ownerActorId,
        public readonly Option $serviceIconId,
        public readonly int $number,
        public readonly string $provider,
        public readonly IntegrationAccountStatus $status,
        public readonly Option $codeDigest,
        public readonly Carbon $codeExpiresAt,
        public readonly Option $login,
        public readonly Option $secretReference,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $connectionHash,
        public readonly Option $readsHash,
        public readonly Option $name,
        public readonly Option $signInRefusedAt,
        public readonly Option $keyToken,
        public readonly ChatAccountAccess $newChats,
        public readonly Option $server,
        public readonly UpdateUse $updateUse,
        public readonly Option $keyEndsOn,
        public readonly Option $keyEndNotedFor,
        public readonly Option $keyScope,
        public readonly Option $iconSoughtAt,
        public readonly Option $connectCommand,
        public readonly string $recipientName,
        public readonly string $serviceName,
        #[RelatedResourceOf(DescribedService::class)]
        public readonly Option $describedService,
        #[RelatedResourceOf(RepositoryImport::class)]
        #[DataCollectionOf(RepositoryImportResource::class)]
        public readonly Collection $imports,
        #[RelatedResourceOf(RepositoryImport::class)]
        #[DataCollectionOf(RepositoryImportResource::class)]
        public readonly Collection $newestImports,
        #[RelatedResourceOf(ServiceIcon::class)]
        public readonly Option $serviceIcon,
        #[RelatedResourceOf(RepositoryImport::class)]
        #[DataCollectionOf(RepositoryImportResource::class)]
        public readonly Collection $waitingImports,
    ) {}

    /**
     * The notice that says the account is disconnected.
     */
    public function disconnectedNotice(): string
    {
        return __('integrations.account_resource.disconnected_notice', ['label' => $this->serviceName]);
    }
}
