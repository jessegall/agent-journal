<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * Who a request from a container comes from: the agent, and what the run or the process with the token works on. Or a
 * user, for whom the journal's own Git reads one repository with the accounts of that user.
 */
final readonly class ContainerCaller
{
    /**
     * @param  string  $actorId
     * @param  list<string>  $subjects  such as inboxes, that of the start first; none for a process no chat shows
     * @param  bool  $isJournal  whether it is the journal's own Git, which reads for the agent
     * @param  Option<RepositoryAddress>  $onlyRepository  the only one a user reads; none for an agent
     */
    public function __construct(
        public string $actorId,
        public array $subjects = [],
        public bool $isJournal = false,
        public Option $onlyRepository = new None(),
    ) {}
}
