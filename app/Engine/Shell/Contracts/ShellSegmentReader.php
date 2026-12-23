<?php

declare(strict_types=1);

namespace App\Engine\Shell\Contracts;

use App\Engine\Options\Option;
use App\Engine\Shell\Segments\Dto\ShellCallProgress;
use App\Engine\Shell\Segments\Dto\ShellSegmentTime;

/**
 * Reads the shell segments kept of the actors' tool calls and background processes.
 */
interface ShellSegmentReader
{
    /**
     * One kept segment with its times, or none when it is no longer kept.
     *
     * @param  string  $segmentId
     * @return Option<ShellSegmentTime>
     */
    public function segment(string $segmentId): Option;

    /**
     * The kept segments of one shell tool call; none once they are no longer kept, and for a line that was not wrapped.
     *
     * @param  string  $callId  the id the journal saved the request under
     * @return ShellCallProgress
     */
    public function segmentsOfCall(string $callId): ShellCallProgress;

    /**
     * The actor whose tool call holds the segment, or none when the segment is not kept.
     *
     * @param  string  $segmentId
     * @return Option<string>
     */
    public function actorOf(string $segmentId): Option;

    /**
     * The actor of the background process that runs with the token; none for another token and once the process ended.
     *
     * @param  string  $processId
     * @param  string  $token
     * @return Option<string>
     */
    public function actorWithProcessToken(string $processId, string $token): Option;
}
