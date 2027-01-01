<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonInterface;

/**
 * A message that may be sent more than once, or that was written before it is sent.
 */
final class MessageCopy extends JournalDto
{
    /**
     * @param  Option<string>  $key  the same each time the message is sent, so it is written once; none for one sent once
     * @param  int  $revision  which version of the message this is; a newer one gives it its words
     * @param  Option<CarbonInterface>  $writtenAt  when it was written, where it then stands in the inbox; none for now
     * @param  bool  $requestsAnswer  whether its writer needs an answer to it
     * @param  bool  $isGrowing  whether its writer was still writing it, so a longer version is the rest of it and no change
     * @param  Option<string>  $bulkId  the same for each message of one that goes to several agents; none for one alone
     * @param  Option<string>  $writtenForActorId  the agent whose message started the turn the message opens
     * @param  bool  $isNarration  whether its writer wrote it on the way, to nobody
     * @param  list<string>  $workSubjects  what whoever it is written for worked for
     * @param  bool  $isFromPage  whether a person typed it on a page of the journal
     * @param  list<string>  $seenIds  what the page showed the writer of one typed there
     * @param  list<string>  $turnIds  the messages the turn that wrote it took; none outside a turn
     */
    public function __construct(
        public readonly Option $key = new None(),
        public readonly int $revision = 0,
        public readonly Option $writtenAt = new None(),
        public readonly bool $requestsAnswer = false,
        public readonly bool $isGrowing = false,
        public readonly Option $bulkId = new None(),
        public readonly Option $writtenForActorId = new None(),
        public readonly bool $isNarration = false,
        public readonly array $workSubjects = [],
        public readonly bool $isFromPage = false,
        public readonly array $seenIds = [],
        public readonly array $turnIds = [],
    ) {}

    /**
     * A message sent once that a person typed on a page of the journal.
     */
    public static function typedOnPage(): self
    {
        return new self(isFromPage: true);
    }

    /**
     * The same, as a person typed it on a page of the journal.
     *
     * @param  list<string>  $seenIds  what the page showed the writer
     * @return self
     */
    public function fromPage(array $seenIds = []): self
    {
        return clone ($this, [
            'isFromPage' => true,
            'seenIds' => $seenIds,
        ]);
    }

    /**
     * The same, as the answer of a turn that took these messages.
     *
     * @param  list<string>  $turnIds
     * @return self
     */
    public function ofTurn(array $turnIds): self
    {
        return clone ($this, ['turnIds' => $turnIds]);
    }

    /**
     * The version of the message with the key.
     *
     * @param  string  $key
     * @param  int  $revision
     * @param  bool  $requestsAnswer
     * @param  list<string>  $workSubjects  what whoever it is written for worked for
     * @return self
     */
    public static function keyed(
        string $key,
        int $revision,
        bool $requestsAnswer = false,
        array $workSubjects = [],
    ): self {
        return new self(new Some($key), $revision, requestsAnswer: $requestsAnswer, workSubjects: $workSubjects);
    }

    /**
     * Narration written now or at that moment.
     *
     * @param  Option<CarbonInterface>  $writtenAt
     * @return self
     */
    public static function narration(Option $writtenAt = new None()): self
    {
        return new self(writtenAt: $writtenAt, isNarration: true);
    }

    /**
     * A message sent once that stands in the inbox where it was written; one written now without that moment.
     *
     * @param  Option<CarbonInterface>  $writtenAt
     * @return self
     */
    public static function placedAt(Option $writtenAt = new None()): self
    {
        return new self(writtenAt: $writtenAt);
    }
}
