<?php

declare(strict_types=1);

namespace App\Engine\Recordings\Contracts;

use App\Engine\Options\Option;
use App\Engine\Recordings\Data\RecordedMessageData;
use App\Engine\Recordings\RedisRecordedLines;
use Illuminate\Container\Attributes\Bind;

/**
 * The lines every program adds to a recording and one program takes out, in one order for all of them.
 */
#[Bind(RedisRecordedLines::class)]
interface RecordedLines
{
    /**
     * Adds the line at the end and gives its number, the first being 1.
     */
    public function add(string $recordingId, RecordedMessageData $message): int;

    /**
     * Takes the oldest line out, or waits the seconds for one; none when no line came.
     *
     * @param  string  $recordingId
     * @param  int  $seconds
     * @return Option<RecordedMessageData>
     */
    public function take(string $recordingId, int $seconds): Option;
}
