<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use App\Deprecated\Processes\Enums\OutputStream;
use Domain\Chat\Data\StreamPositionData;
use Domain\Chat\Enums\TerminalDirection;

/**
 * @deprecated
 */
final readonly class TerminalPosition
{
    /**
     * @param  list<StreamPositionData>  $offsets
     */
    public function __construct(
        public string $occurrence,
        public string $segment,
        public TerminalDirection $direction,
        public array $offsets,
    ) {}

    public function offsetOf(OutputStream $stream): int
    {
        foreach ($this->offsets as $offset) {
            if ($this->belongsToStream($offset, $stream)) {
                return $offset->byte;
            }
        }

        return 0;
    }

    private function belongsToStream(
        StreamPositionData $offset,
        OutputStream $stream,
    ): bool {
        return $offset->stream === $stream;
    }
}
