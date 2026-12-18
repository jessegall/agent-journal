<?php

declare(strict_types=1);

namespace Domain\Integrations\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Enums\IntegrationAccountStatus;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * An integration account as it is sent out; the sealed token's reference is never part of it. While the account waits
 * it carries the line that connects it.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class IntegrationAccountResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  int  $number
     * @param  string  $provider
     * @param  IntegrationAccountStatus  $status
     * @param  Carbon  $codeExpiresAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  string  $recipientName
     * @param  string  $serviceName
     * @param  Option<string>  $codeDigest
     * @param  Option<string>  $login
     * @param  Option<string>  $remoteId
     * @param  Option<string>  $secretRef
     * @param  Option<string>  $connectionHash
     * @param  Option<string>  $readsHash
     * @param  Option<string>  $connectCommand
     * @param  Collection<int, RepositoryImportResource>  $imports
     * @param  Collection<int, RepositoryImportResource>  $newestImports
     * @param  Collection<int, RepositoryImportResource>  $waitingImports
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $provider,
        public readonly IntegrationAccountStatus $status,
        public readonly Carbon $codeExpiresAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly string $recipientName,
        public readonly string $serviceName,
        public readonly Option $codeDigest = new None(),
        public readonly Option $login = new None(),
        public readonly Option $remoteId = new None(),
        public readonly Option $secretRef = new None(),
        public readonly Option $connectionHash = new None(),
        public readonly Option $readsHash = new None(),
        public readonly Option $connectCommand = new None(),
        #[DataCollectionOf(RepositoryImportResource::class)]
        public readonly Collection $imports = new Collection(),
        #[DataCollectionOf(RepositoryImportResource::class)]
        public readonly Collection $newestImports = new Collection(),
        #[DataCollectionOf(RepositoryImportResource::class)]
        public readonly Collection $waitingImports = new Collection(),
    ) {}

    /**
     * The notice that says the account is disconnected.
     */
    public function disconnectedNotice(): string
    {
        return __('integrations.account_resource.disconnected_notice', ['label' => $this->serviceName]);
    }
}
