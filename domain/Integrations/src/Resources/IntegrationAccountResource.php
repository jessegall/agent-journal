<?php

declare(strict_types=1);

namespace Domain\Integrations\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Integrations\Enums\IntegrationAccountStatus;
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
     * @param  string  $serviceName
     * @param  IntegrationAccountStatus  $status
     * @param  Option<string>  $login
     * @param  Option<string>  $remoteId
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $provider,
        public readonly string $serviceName,
        public readonly IntegrationAccountStatus $status,
        public readonly Option $login,
        public readonly Option $remoteId,
    ) {}

    /**
     * The notice that says the account is disconnected.
     */
    public function disconnectedNotice(): string
    {
        return __('integrations.account_resource.disconnected_notice', ['label' => $this->serviceName]);
    }
}
