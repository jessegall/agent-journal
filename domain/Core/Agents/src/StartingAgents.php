<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Closure;
use Domain\Core\Agents\Support\AgentStartsReader;
use Override;

/**
 * Gives the ids of the actors that start for one inbox and do not read its message yet.
 *
 * @implements ResultFormat<list<string>>
 */
final readonly class StartingAgents implements ResultFormat
{
    /**
     * @param  AgentStartsReader  $starts
     * @param  Option<string>  $inboxId  the inbox they start for; none until it is chosen, and then nothing can be read
     */
    public function __construct(private AgentStartsReader $starts, private Option $inboxId = new None()) {}

    /**
     * Those that start for the inbox.
     */
    public function forInbox(string $inboxId): self
    {
        return clone ($this, ['inboxId' => new Some($inboxId)]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(ResourceFilters $filters, ModelQuery $query, Closure $recordOf): array
    {
        return $this->starts->startingAmong($filters->applyTo($query), $this->inboxId->get());
    }
}
