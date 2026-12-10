<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Data;

use App\Deprecated\Processes\Enums\OutputStream;
use Spatie\LaravelData\Data;

/**
 * The last lines of a segment's stream, as diagnostic output, and the bytes before them.
 *
 * @deprecated
 */
final class OutputTail extends Data
{
    /**
     * What the tail is, for the agent that reads it.
     */
    public const string LABEL = 'diagnostic output';

    public function __construct(
        public readonly string $label,
        public readonly string $stream,
        public readonly string $text,
        public readonly int $before,
        public readonly int $end,
    ) {}

    /**
     * The tail of a run that ran no segment, such as one stopped before it started: nothing was written to the stream.
     */
    public static function ofNoSegment(OutputStream $stream): self
    {
        return new self(self::LABEL, $stream->value, '', 0, 0);
    }
}
