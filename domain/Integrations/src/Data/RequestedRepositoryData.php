<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Enums\RepositoryAnswer;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;

/**
 * One repository somebody wants to reach with an account, and the answer of the user of that account.
 */
final class RequestedRepositoryData extends JournalData
{
    public function __construct(
        public readonly string $host,
        public readonly string $repository,
        public readonly bool $canWrite,
        public readonly RepositoryAnswer $answer,
    ) {}

    /**
     * The repository at the address, which waits for an answer.
     */
    public static function waiting(RepositoryAddress $address, bool $canWrite): self
    {
        return new self($address->host, $address->fullName(), $canWrite, RepositoryAnswer::Waiting);
    }

    /**
     * Whether it waits for an answer.
     */
    public function isWaiting(): bool
    {
        return $this->answer->is(RepositoryAnswer::Waiting);
    }

    /**
     * Whether its user decided about it.
     */
    public function isDecided(): bool
    {
        return ! $this->isWaiting();
    }

    /**
     * Whether it is the repository at the address, however its capitals are written: an answer for one counts for all.
     */
    public function isAt(RepositoryAddress $address): bool
    {
        return $this->address()->isLike($address);
    }

    /**
     * The same repository with the answer.
     */
    public function answered(RepositoryAnswer $answer): self
    {
        return new self($this->host, $this->repository, $this->canWrite, $answer);
    }

    /**
     * Where it stands.
     */
    public function address(): RepositoryAddress
    {
        return RepositoryAddress::on($this->host, $this->repository)->getOrThrow(IntegrationAccountRefused::noAddress());
    }
}
