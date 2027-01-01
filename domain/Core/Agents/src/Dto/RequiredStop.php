<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;

/**
 * What an agent that wants to stop still has to do first, and how often a stop was refused for it already.
 */
final class RequiredStop extends JournalDto
{
    /**
     * After how many refused stops in a row the turn may end.
     */
    public const int REFUSED_STOPS_LIMIT = 3;

    /**
     * After how many refusals for one duty the turn may end, whatever tools of the journal came between.
     */
    public const int DUTY_REFUSALS_LIMIT = 6;

    /**
     * @param  list<RequiredGoalItem>  $items  the oldest first
     * @param  int  $refusedStops
     * @param  bool  $isQuiet  whether nothing may refuse this stop
     * @param  int  $dutyRefusals  how often a stop was refused for the duty that leads
     */
    public function __construct(
        public readonly array $items = [],
        public readonly int $refusedStops = 0,
        public readonly bool $isQuiet = false,
        public readonly int $dutyRefusals = 0,
    ) {}

    /**
     * Whether the duty about the message is the one to refuse the stop for.
     */
    public function isLedBy(string $inboxId, string $messageId): bool
    {
        if ($this->isQuiet || $this->isSpent()) {
            return false;
        }

        return $this->items !== [] && $this->items[0]->isAbout($inboxId, $messageId);
    }

    /**
     * Whether every refusal it gets was given.
     */
    public function isSpent(): bool
    {
        return $this->refusedStops >= self::REFUSED_STOPS_LIMIT || $this->dutyRefusals >= self::DUTY_REFUSALS_LIMIT;
    }
}
