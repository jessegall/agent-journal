<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Git\RepositoryAddress;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * Who a request from a container comes from: the agent, and what the run or the process with the token works on. Or a
 * user, for whom the journal's own Git reads a repository with the accounts of that user.
 */
final readonly class ContainerCaller
{
    /**
     * @param  string  $actorId
     * @param  list<string>  $subjects  such as inboxes, that of the start first; none for a process no chat shows
     * @param  bool  $isJournal  whether it is the journal's own Git, which reads for the agent
     * @param  Option<RepositoryAddress>  $onlyRepository  the only one the key opens; none for a key without that limit
     * @param  Option<string>  $onlyAccount  the one account of the user the key reads with, or anyone's way in
     */
    public function __construct(
        public string $actorId,
        public array $subjects = [],
        public bool $isJournal = false,
        public Option $onlyRepository = new None(),
        public Option $onlyAccount = new None(),
    ) {}

    /**
     * Whether the key of the request opens the repository at all.
     */
    public function isOpenedFor(RepositoryAddress $address): bool
    {
        return $this->onlyRepository->filterNot($address->equals(...))->isEmpty();
    }
}
