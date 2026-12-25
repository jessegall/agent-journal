<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Agents\Enums\SubagentStatus;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\NativeOccurrence;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * How a subagent of a list stands, read for all of them at once: its status, and a digest that changes whenever what
 * is shown of it does.
 */
final class SubagentStanding extends JournalDto
{
    /**
     * @param  string  $agentId
     * @param  SubagentStatus  $status
     * @param  string  $digest
     * @param  Option<SubagentProgress>  $progress  none for one that is over for sure, whose progress nobody read
     */
    public function __construct(
        #[Ulid]
        public readonly string $agentId,
        public readonly SubagentStatus $status,
        public readonly string $digest,
        public readonly Option $progress,
    ) {}

    /**
     * How the subagent stands by its progress. When it last changed counts only once it is over, as only then is it
     * shown.
     */
    public static function ofProgress(Agent $agent, SubagentProgress $progress): self
    {
        $endedAt = $progress->status->isOver() ? $progress->changedAt->getTimestamp() : 0;

        $facts = [
            ...array_values($agent->getAttributes()),
            $progress->label(),
            $progress->currentTool->getOrElse(''),
            $progress->startedAt->getTimestamp(),
            $endedAt,
        ];

        return new self($agent->id, $progress->status, self::digestOf($facts), new Some($progress));
    }

    /**
     * How a native child stands as its host left it.
     */
    public static function ofNative(Agent $agent, NativeOccurrence $occurrence): self
    {
        $facts = [...array_values($agent->getAttributes()), $occurrence->updated_at->getTimestamp()];

        return new self($agent->id, SubagentStatus::ofNative($occurrence->status), self::digestOf($facts), new None());
    }

    /**
     * How a journal subagent stands that wrote its report.
     */
    public static function ofReported(Agent $agent): self
    {
        $digest = self::digestOf(array_values($agent->getAttributes()));

        return new self($agent->id, SubagentStatus::Finished, $digest, new None());
    }

    /**
     * The digest of the facts what is shown of a subagent is made of.
     *
     * @param  list<mixed>  $facts
     * @return string
     */
    private static function digestOf(array $facts): string
    {
        return hash('sha256', json_encode($facts, JSON_THROW_ON_ERROR));
    }
}
