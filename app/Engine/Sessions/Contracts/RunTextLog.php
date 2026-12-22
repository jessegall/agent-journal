<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Contracts;

use App\Engine\Options\Option;
use App\Engine\Sessions\Data\RunTextPieceData;
use App\Engine\Sessions\Dto\RunOrigin;
use Carbon\CarbonImmutable;
use Closure;
use Generator;

/**
 * The texts an agent in a terminal wrote since its last message, passed on while it writes them.
 */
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
     * What the run wrote that stands in no message yet, a text at a time in the order they were written, without one that
     * holds an access key.
     *
     * @param  RunOrigin  $origin
     * @return list<string>
     */
    public function textsOf(RunOrigin $origin): array;

    /**
     * What stands in no message yet, with the texts the driver told of with a tool, which may come before the same text
     * is added, or after it.
     *
     * @param  RunOrigin  $origin
     * @param  array<string, string>  $told  by the driver's id of each
     * @return list<string>
     */
    public function textsWith(RunOrigin $origin, array $told): array;

    /**
     * Gives what the run wrote that stands in no message yet to the writer, one write at a time for the run while no new
     * piece comes in, and keeps that just that stands in a message once the writer says it wrote it.
     *
     * @param  RunOrigin  $origin
     * @param  Closure(list<string>, Option<CarbonImmutable>): bool  $write  writes the texts, when the first was written if the
     *                                                                       driver said, and says whether it did
     */
    public function writeUnwritten(RunOrigin $origin, Closure $write): void;

    /**
     * Goes through the steps while no one else writes the texts of the run and no new piece comes in, so what the steps
     * read as unwritten still is when they write it. While another writes them it goes through no step: the texts stay
     * unwritten, for the next one that writes them.
     *
     * @template TStep
     *
     * @param  RunOrigin  $origin
     * @param  Closure(): iterable<int, TStep>  $steps
     * @return Generator<int, TStep>
     */
    public function whileLocked(RunOrigin $origin, Closure $steps): Generator;

    /**
     * Keeps that everything written so far stands in a message, also of a text that is still being written, and that the
     * texts the driver told of do. Such a text is not shown again when it is added later.
     *
     * @param  RunOrigin  $origin
     * @param  array<string, string>  $told  by the driver's id of each
     */
    public function markWritten(RunOrigin $origin, array $told = []): void;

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
     * Forgets the texts of the run's turn that ended, but keeps the words it closed with, as the driver may tell of them
     * once more when the next turn starts.
     *
     * @param  RunOrigin  $origin
     * @param  string  $closingWords
     */
    public function close(RunOrigin $origin, string $closingWords): void;
}
