<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What comes on the list of a chat: an address or owner/name, or the name of an owner for every repository there.
 */
final class AddChatRepositoryData extends CommandData
{
    public function __construct(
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
     * The address of the repository; refused for a text that is none, or one of another server.
     */
    public function address(): RepositoryAddress
    {
        return RepositoryAddress::read($this->repository)
            ->orElse(RepositoryAddress::on(self::host(), $this->repository))
            ->filter(static fn (RepositoryAddress $found): bool => $found->host === self::host())
            ->getOrThrow(IntegrationAccountRefused::noAddress());
    }

    /**
     * The server the repositories are at.
     */
    public static function host(): string
    {
        return IntegrationManifestData::GIT_HOST;
    }
}
