<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

/**
 * The chats the turn of an agent counts for: those whose accounts it may use, and those that reached it later, which
 * each have to allow an account as well. The lists of the agent narrow what they allow.
 */
final readonly class TurnChats
{
    /**
     * @param  list<string>  $offeringIds
     * @param  list<string>  $limitingIds
     * @param  ServiceLimit  $limit
     * @param  list<string>  $approvalOnlyIds  chats that count for approvals alone
     */
    public function __construct(
        public array $offeringIds,
        public array $limitingIds = [],
        public ServiceLimit $limit = new ServiceLimit(),
        public array $approvalOnlyIds = [],
    ) {}

    /**
     * The same chats, narrowed by the lists of the agent.
     */
    public function narrowedTo(ServiceLimit $limit): self
    {
        return new self($this->offeringIds, $this->limitingIds, $limit, $this->approvalOnlyIds);
    }

    /**
     * The chats that offer accounts alone, without those that reached the turn later.
     */
    public function offeringOnly(): self
    {
        return new self($this->offeringIds, limit: $this->limit);
    }

    /**
     * The same chats, limited by these as well.
     *
     * @param  list<string>  $chatIds
     * @return self
     */
    public function limitedAlsoBy(array $chatIds): self
    {
        $limitingIds = array_values(array_unique([...$this->limitingIds, ...$chatIds]));

        return new self($this->offeringIds, $limitingIds, $this->limit, $this->approvalOnlyIds);
    }

    /**
     * The chats as they count for whether something needs approval: those that count for approvals alone limit it too.
     */
    public function forApproval(): self
    {
        return $this->limitedAlsoBy($this->approvalOnlyIds);
    }

    /**
     * Every chat of the turn.
     *
     * @return list<string>
     */
    public function allIds(): array
    {
        return [...$this->offeringIds, ...$this->limitingIds];
    }
}
