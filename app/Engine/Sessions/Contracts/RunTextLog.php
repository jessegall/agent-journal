<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Contracts;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions;
use App\Engine\Sessions\Data\RunTextPieceData;
use App\Engine\Sessions\Data\StoppedTextData;
use App\Engine\Sessions\Dto\RunOrigin;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Closure;
use Generator;
use Illuminate\Container\Attributes\Bind;

/**
 * The texts an agent in a terminal wrote since its last message, passed on while it writes them.
 */
#[Bind(Sessions\RunTextLog::class)]
interface RunTextLog
{
    /**
     * Adds the next lines of a text of the run, and passes them on to those who show it; a text with an access key is
     * passed on no further.
     */
    public function add(RunOrigin $origin, RunTextPieceData $piece): void;

    /**
     * Adds the next lines of a text of the run without passing them on, as those who show it have them already.
     */
    public function keep(RunOrigin $origin, RunTextPieceData $piece): void;

    /**
     * What the run wrote that stands in no message yet, a text at a time in the order they were written, with those the
     * driver only reported last, and without one that holds an access key.
     *
     * @param  RunOrigin  $origin
     * @return list<string>
     */
    public function textsOf(RunOrigin $origin): array;

    /**
     * Notes the tool the agent requests, with the texts the driver reports with it. Every text written so far stays to be
     * written, but before a tool of the journal the newest one waits, as a reply may follow it, unless its start stands in
     * a message already.
     *
     * @param  RunOrigin  $origin
     * @param  array<string, string>  $reported  by the driver's id of each
     * @param  bool  $isWork  whether the tool is not one of the journal's own
     * @param  Option<CarbonInterface>  $reportedAt  when the last of those was written; none when the driver did not say
     * @param  Option<CarbonInterface>  $calledAt  when the agent used the tool; none for now
     */
    public function noteTool(
        RunOrigin $origin,
        array $reported,
        bool $isWork,
        Option $reportedAt = new None(),
        Option $calledAt = new None(),
    ): void;

    /**
     * Remembers when the turn the run ends with was stopped, so a text of an unknown time that still comes in stands
     * before that moment.
     */
    public function noteStop(RunOrigin $origin, CarbonImmutable $stoppedAt): void;

    /**
     * Notes that the agent sent its reply with a tool: the texts that waited count as written, and so does one that comes
     * in later, when the driver says it was written before the reply and after any other work.
     *
     * @param  RunOrigin  $origin
     * @param  array<string, string>  $reported  by the driver's id of each
     * @param  Option<CarbonInterface>  $calledAt  when the agent used the tool; none for now
     */
    public function noteReply(RunOrigin $origin, array $reported, Option $calledAt = new None()): void;

    /**
     * Notes that the agent sent its report to another agent with a tool: all it wrote before counts as written, also a
     * text that comes in later, as the lines of its work are no part of the report.
     *
     * @param  RunOrigin  $origin
     * @param  array<string, string>  $reported  by the driver's id of each
     * @param  Option<CarbonInterface>  $calledAt  when the agent used the tool; none for now
     */
    public function noteReport(RunOrigin $origin, array $reported, Option $calledAt = new None()): void;

    /**
     * Counts a text that reads as these closing words as written, as they only close an answer sent with a tool. One the
     * driver shows later counts too, until the turn closes with other words.
     */
    public function letGo(RunOrigin $origin, string $closingWords): void;

    /**
     * What stands in no message yet and stays to be written, whatever the agent does next.
     *
     * @param  RunOrigin  $origin
     * @return list<string>
     */
    public function stayingTextsOf(RunOrigin $origin): array;

    /**
     * When the first of the staying texts was written; none when the driver did not say and it waited for no tool.
     *
     * @param  RunOrigin  $origin
     * @return Option<CarbonImmutable>
     */
    public function stayingSince(RunOrigin $origin): Option;

    /**
     * When the driver wrote the text; none when it did not say.
     *
     * @param  RunOrigin  $origin
     * @param  string  $text  one that stands in no message yet
     * @return Option<CarbonImmutable>
     */
    public function writtenAtOf(RunOrigin $origin, string $text): Option;

    /**
     * Gives each text of the run that stands in no message yet to the writer, one write at a time for the run while no
     * new piece comes in, and keeps that it stands in a message once the writer says it wrote it. After a stop the last
     * of them takes the lines that still come in.
     *
     * @param  RunOrigin  $origin
     * @param  Closure(string, Option<CarbonImmutable>, string): bool  $write  gets the text, when it was written and
     *                                                                         its key of sendKeyOf()
     */
    public function writeUnwritten(RunOrigin $origin, Closure $write): void;

    /**
     * The key to send a message with these texts under. It stays the same until they are kept as written, also when more was
     * written after them, so a write that was cut off halfway is found again instead of done twice.
     *
     * @param  RunOrigin  $origin
     * @param  list<string>  $texts  what stands in no message yet, the first text first
     * @return string
     */
    public function sendKeyOf(RunOrigin $origin, array $texts): string;

    /**
     * Goes through the steps while no one else writes the texts of the run and no new piece comes in, so what the steps
     * read as unwritten still is when they write it. While another writes them it goes through no step: the texts stay
     * unwritten, for the next one that writes them. Gives back whether it went through the steps.
     *
     * @template TStep
     *
     * @param  RunOrigin  $origin
     * @param  Closure(): iterable<int, TStep>  $steps
     * @return Generator<int, TStep, mixed, bool>
     */
    public function whileLocked(RunOrigin $origin, Closure $steps): Generator;

    /**
     * Keeps that the texts stand in a message. One the driver only reported is not shown again when it is added later.
     *
     * @param  RunOrigin  $origin
     * @param  list<string>  $texts
     */
    public function markWritten(RunOrigin $origin, array $texts): void;

    /**
     * How much of each text of the run stands in a message already, in bytes, by the id of the text.
     *
     * @param  RunOrigin  $origin
     * @return array<string, int>
     */
    public function lengthsInMessagesOf(RunOrigin $origin): array;

    /**
     * The words the turn closes with, without the start of them that stands in a message already.
     */
    public function unwrittenPartOf(RunOrigin $origin, string $closingWords): string;

    /**
     * Starts anew, once the texts of the run stand in a message.
     */
    public function clear(RunOrigin $origin): void;

    /**
     * Has everyone who shows what the run wrote last take it away, as no message will hold it.
     */
    public function withdraw(RunOrigin $origin): void;

    /**
     * Forgets the texts of the run's turn that ended, but keeps the words it closed with, as the driver may report them
     * once more when the next turn starts.
     *
     * @param  RunOrigin  $origin
     * @param  string  $closingWords
     */
    public function close(RunOrigin $origin, string $closingWords): void;

    /**
     * Has the text of the turn that is stopped now take its last lines, which come in for a moment after the stop.
     *
     * @param  RunOrigin  $origin
     * @param  CarbonImmutable  $stoppedAt
     */
    public function awaitLastLines(RunOrigin $origin, CarbonImmutable $stoppedAt): void;

    /**
     * Keeps that these texts of the stopped turn stand in the message with the key, so lines that still come in belong to
     * it. Without a stop that awaits them nothing changes.
     *
     * @param  RunOrigin  $origin
     * @param  list<string>  $texts
     * @param  string  $key
     * @param  Option<CarbonImmutable>  $writtenAt
     */
    public function noteStoppedMessage(
        RunOrigin $origin,
        array $texts,
        string $key,
        Option $writtenAt = new None(),
    ): void;

    /**
     * The text of the stopped turn that awaits its last lines; none when there is none.
     *
     * @param  RunOrigin  $origin
     * @return Option<StoppedTextData>
     */
    public function stoppedTextOf(RunOrigin $origin): Option;

    /**
     * Ends the wait for last lines: one that comes in later is a text of the run again, without what stands in the
     * message.
     *
     * @param  RunOrigin  $origin
     * @param  bool  $isWritten  whether every line that came in stands in the message
     */
    public function settleStoppedText(RunOrigin $origin, bool $isWritten): void;
}
