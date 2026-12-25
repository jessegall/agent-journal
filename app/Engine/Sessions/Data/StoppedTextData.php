<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * The text of a stopped turn while its last lines still come in, which belong to its message and to no later turn.
 */
final class StoppedTextData extends JournalData
{
    /**
     * @param  string  $stoppedAt
     * @param  Option<string>  $key  what names its message; none while it stands in none
     * @param  Option<string>  $writtenAt  the moment of its message
     * @param  Option<string>  $textId  the driver's id of the text it ended with, which the lines still belong to
     * @param  list<string>  $textsBefore  what stands in the message before that text
     * @param  int  $start  how much of that text stood in messages before this one
     * @param  int  $writtenLength  how much of that text stands in messages now
     * @param  array<int, string>  $pieces  of that text, by their place in it
     * @param  bool  $isSettled  whether lines that come in now no longer belong to it
     */
    public function __construct(
        public readonly string $stoppedAt,
        public readonly Option $key = new None(),
        public readonly Option $writtenAt = new None(),
        public readonly Option $textId = new None(),
        public readonly array $textsBefore = [],
        public readonly int $start = 0,
        public readonly int $writtenLength = 0,
        public readonly array $pieces = [],
        public readonly bool $isSettled = false,
    ) {}

    /**
     * The same once it stands in a message.
     *
     * @param  string  $key
     * @param  string  $textId
     * @param  list<string>  $textsBefore
     * @param  int  $start
     * @param  array<int, string>  $pieces
     * @param  Option<string>  $writtenAt
     * @return self
     */
    public function inMessage(
        string $key,
        string $textId,
        array $textsBefore,
        int $start,
        array $pieces,
        Option $writtenAt = new None(),
    ): self {
        return clone ($this, [
            'key' => new Some($key),
            'writtenAt' => $writtenAt,
            'textId' => new Some($textId),
            'textsBefore' => $textsBefore,
            'start' => $start,
            'writtenLength' => strlen(implode($pieces)),
            'pieces' => $pieces,
        ]);
    }

    /**
     * Whether the piece is one of its last lines. The driver may give a later text the same id, whose first words differ.
     */
    public function takes(RunTextPieceData $piece): bool
    {
        if ($this->isSettled || ! $this->textId->select($piece->textId)->isDefined()) {
            return false;
        }

        return Option::fromArraysValue($this->pieces, $piece->index)->getOrElse($piece->words) === $piece->words;
    }

    /**
     * The same with the piece in its place.
     */
    public function withPiece(RunTextPieceData $piece): self
    {
        $pieces = $this->pieces;

        $pieces[$piece->index] = $piece->words;

        ksort($pieces);

        return clone ($this, ['pieces' => $pieces]);
    }

    /**
     * The same once no line belongs to it any more.
     */
    public function settled(): self
    {
        return clone ($this, ['isSettled' => true]);
    }

    /**
     * The same once every line that came in stands in its message.
     */
    public function writtenWhole(): self
    {
        return clone ($this, ['writtenLength' => strlen($this->lastText())]);
    }

    /**
     * Whether every line that came in stands in its message.
     */
    public function isWhole(): bool
    {
        return $this->writtenLength === strlen($this->lastText());
    }

    /**
     * Whether lines came in since its message was written.
     */
    public function hasGrown(): bool
    {
        return ! $this->isSettled && strlen($this->lastText()) > $this->writtenLength;
    }

    /**
     * The text it ended with, as far as it came in.
     */
    public function lastText(): string
    {
        return implode($this->pieces);
    }

    /**
     * The whole message as it is with every line that came in.
     */
    public function body(): string
    {
        $rest = substr($this->lastText(), $this->start);

        return implode("\n\n", [...$this->textsBefore, trim($rest)]);
    }
}
