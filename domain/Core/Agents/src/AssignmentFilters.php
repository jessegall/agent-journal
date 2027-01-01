<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Models\AgentAssignment;
use Override;

/**
 * Which work that agents gave their child agents to read.
 *
 * @extends ResourceFilters<AgentAssignment>
 */
final readonly class AssignmentFilters extends ResourceFilters
{
    /**
     * The work the agent gave for the request; none for a request it did not make before.
     *
     * @param  string  $parentActorId
     * @param  string  $requestDigest  the digest that recognises the request
     * @return self
     */
    public static function ofRequest(string $parentActorId, string $requestDigest): self
    {
        return self::all()->whereBounded(
            static fn (ModelQuery $query): ModelQuery => $query
                ->forParentActor($parentActorId)
                ->forRequest($requestDigest),
        );
    }

    /**
     * The work that was handed to the agent; none for one that no agent gave work.
     */
    public static function handedTo(string $actorId): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->forChildActor($actorId));
    }

    /**
     * Keeps the work on the record as long as its holder is the one of then.
     */
    public function about(RecordReference $record, int $holderRevision): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->heldAt($record, $holderRevision));
    }

    /**
     * Keeps the work the agent gave.
     */
    public function givenBy(string $parentActorId): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->forParentActor($parentActorId));
    }

    /**
     * Keeps the work whose child reported on the newest of it and asks nothing.
     */
    public function reported(): self
    {
        return $this->where(static fn (ModelQuery $query): ModelQuery => $query->reported());
    }

    /**
     * The first given first.
     */
    #[Override]
    protected function inDefaultOrder(): static
    {
        return $this->inOrder(static fn (ModelQuery $query): ModelQuery => $query->oldest('id'));
    }
}
