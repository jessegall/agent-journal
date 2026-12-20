<?php

declare(strict_types=1);

namespace App\Engine\Http\Exceptions;

use RuntimeException;

/**
 * A stream that holds more than may be read of it.
 */
final class StreamLimitExceeded extends RuntimeException
{
    /**
     * Refuses a stream with more than the number of bytes.
     */
    public static function of(int $bytesLimit): self
    {
        return new self("The stream holds more than {$bytesLimit} bytes.");
    }
}
