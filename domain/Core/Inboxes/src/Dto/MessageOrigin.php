<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Dto;

use App\Engine\Bus\Data\ChainData;
use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonInterface;
use Domain\Core\Inboxes\Enums\MessageGuarding;

/**
 * Where a new message comes from: what led to it, what its writer worked for, and when and under which key it was sent.
 */
final class MessageOrigin extends JournalDto
{
    /**
     * @param  list<string>  $workSubjects  what its writer worked for; empty for a user, who works in no turn
     * @param  Option<ChainData>  $chain  what led to it, for one the journal or an agent wrote because of an automation
     * @param  int  $revision  the version it was written in, for one with a key
     * @param  Option<string>  $sendKey  the same each time it is sent, so it is written once
     * @param  Option<CarbonInterface>  $writtenAt  when it was written, for one that arrives later
     * @param  Option<string>  $bulkId  the same for each message of one that goes to several agents
     * @param  MessageGuarding  $guarding  how a refusal of a guard is handled
     * @param  Option<string>  $writtenForActorId  the agent whose message started the turn these words open
     * @param  Option<int>  $number  the number the message gets, when the newest of its inbox were read already
     * @param  bool  $isNarration  whether its writer wrote it on the way, to nobody
     * @param  bool  $isFromPage  whether a person typed it on a page of the journal
     * @param  list<string>  $seenIds  what the page showed the writer of one typed there
     * @param  list<string>  $turnIds  the messages the turn that wrote it took
     */
    public function __construct(
        public readonly array $workSubjects = [],
        public readonly Option $chain = new None(),
        public readonly int $revision = 0,
        public readonly Option $sendKey = new None(),
        public readonly Option $writtenAt = new None(),
        public readonly Option $bulkId = new None(),
        public readonly MessageGuarding $guarding = MessageGuarding::Noticed,
        public readonly Option $writtenForActorId = new None(),
        public readonly Option $number = new None(),
        public readonly bool $isNarration = false,
        public readonly bool $isFromPage = false,
        public readonly array $seenIds = [],
        public readonly array $turnIds = [],
    ) {}

    /**
     * The origin of a message that gets the number.
     */
    public function numbered(int $number): self
    {
        return clone ($this, ['number' => new Some($number)]);
    }

    /**
     * The origin of the message that opens words written for the agent.
     *
     * @param  Option<string>  $writtenForActorId
     * @return self
     */
    public function opening(Option $writtenForActorId): self
    {
        return clone ($this, ['writtenForActorId' => $writtenForActorId]);
    }

    /**
     * The origin of one of several messages written from one text, so its send key is its own.
     */
    public function at(int $position): self
    {
        return clone ($this, ['sendKey' => $this->sendKey->map(self::numberedKey(?, $position))]);
    }

    /**
     * The send key of the message at the position.
     */
    private static function numberedKey(string $key, int $position): string
    {
        return hash('sha256', "{$key}:{$position}");
    }
}
