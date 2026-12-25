<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;

/**
 * Who got a message sent to several agents, and who did not.
 */
final class BulkMessageOutcome extends JournalDto
{
    /**
     * @param  list<SentMessage>  $sent
     * @param  list<LeftOutAgent>  $leftOut
     */
    public function __construct(public readonly array $sent, public readonly array $leftOut) {}

    /**
     * What came of sending the message to each agent, with those that got it apart from those that did not.
     *
     * @param  list<SentMessage|LeftOutAgent>  $outcomes
     * @return self
     */
    public static function of(array $outcomes): self
    {
        $sent = array_filter($outcomes, static fn (object $outcome): bool => $outcome instanceof SentMessage);
        $leftOut = array_filter($outcomes, static fn (object $outcome): bool => $outcome instanceof LeftOutAgent);

        return new self(array_values($sent), array_values($leftOut));
    }
}
