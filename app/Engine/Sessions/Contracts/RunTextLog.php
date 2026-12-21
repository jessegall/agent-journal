<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Contracts;

use App\Engine\Sessions\Data\RunTextPieceData;
use App\Engine\Sessions\Dto\RunOrigin;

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
     * What the run wrote that stands in no message yet, a text at a time in the order they were written, without one that
     * holds an access key.
     *
     * @param  RunOrigin  $origin
     * @return list<string>
     */
    public function textsOf(RunOrigin $origin): array;

    /**
     * Keeps that everything written so far stands in a message, also of a text that is still being written.
     */
    public function markWritten(RunOrigin $origin): void;

    /**
     * The words the turn closes with, without the start of them that stands in a message already.
     */
    public function unwrittenPartOf(RunOrigin $origin, string $closingWords): string;

    /**
     * Starts anew, once the texts of the run stand in a message.
     */
    public function clear(RunOrigin $origin): void;
}
