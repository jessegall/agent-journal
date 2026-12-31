<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;
use Domain\Integrations\Contracts\ServiceContract;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * A connected service with what a list of an agent can say about it.
 */
final class ConnectedServiceRecord extends JournalDto implements ServiceContract
{
    /**
     * @param  string  $id
     * @param  string  $ownerActorId
     * @param  string  $name
     * @param  bool  $isReadOnly
     * @param  list<ChatAccountAccess>  $accesses
     */
    public function __construct(
        public readonly string $id,
        public readonly string $ownerActorId,
        public readonly string $name,
        public readonly bool $isReadOnly,
        public readonly array $accesses,
    ) {}

    /**
     * The service of the account. One whose actions the journal does not know, such as GitHub, counts as one that writes.
     */
    public static function of(IntegrationAccount $account): self
    {
        $service = $account->describedService;
        $isReadOnly = $service !== null && ! $service->definition->hasWrites();

        return new self($account->id, $account->owner_actor_id, $account->displayName(), $isReadOnly, $account->chatAccesses());
    }
}
