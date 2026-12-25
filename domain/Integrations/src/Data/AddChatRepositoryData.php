<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * What comes on the list of a chat: an address or owner/name, or the name of an owner for every repository there.
 */
final class AddChatRepositoryData extends CommandData
{
    public function __construct(
        #[Ulid]
        public readonly string $inboxId,
        #[Trimmed]
        #[Filled, Max(300)]
        public readonly string $repository,
        public readonly bool $isWholeOwner = false,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $inboxId, string $repository, bool $isWholeOwner = false): static
    {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * The address of the repository on the server; refused for a text that is none, or one of another server.
     */
    public function addressOn(string $host): RepositoryAddress
    {
        return RepositoryAddress::typed($this->repository)
            ->filter(static fn (RepositoryAddress $found): bool => $found->host === $host)
            ->getOrThrow(IntegrationAccountRefused::noAddress());
    }
}
