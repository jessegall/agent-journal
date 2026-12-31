<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Domain\Core\Agents\Models\WorkMessage;
use Override;

/**
 * Which messages between agents and their child agents to read.
 *
 * @extends ResourceFilters<WorkMessage>
 */
final readonly class WorkMessageFilters extends ResourceFilters
{
    /**
     * The first written first.
     */
    #[Override]
    protected function inDefaultOrder(): static
    {
        return $this->inOrder(static fn (ModelQuery $query): ModelQuery => $query->oldest('id'));
    }

    /**
     * What the child agent and the agent that started it wrote each other, the first written first.
     */
    public static function withChild(string $agentId): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->withChild($agentId));
    }

    /**
     * What was written with any of the child agents, the first written first.
     */
    public static function withChildren(string ...$agentIds): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->withChildren(array_values($agentIds)));
    }

    /**
     * Also reads whether each message asked for an answer and which message it replies to.
     */
    public function withReplyFacts(): self
    {
        return $this->loading(static fn (ModelQuery $query): ModelQuery => $query->withReplyFacts());
    }

    /**
     * Only the newest, at most this many, the first written first.
     */
    public function last(int $most): self
    {
        // By the time first: by the id alone the database walks every message there is to find those of several agents.
        return $this->limit($most)->inOrder(
            static fn (ModelQuery $query): ModelQuery => $query->latest()->latest('id'),
            isReversed: true,
        );
    }
}
