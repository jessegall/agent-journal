<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Exceptions;

use App\Deprecated\Support\Files\Dtos\FilePath;
use RuntimeException;
use Throwable;

/**
 * A piece of output could not be stored whole, for a full disk or a failed write; the run must stop with its capture
 * incomplete, never go on with bytes missing.
 *
 * @deprecated
 */
final class OutputStorageFailed extends RuntimeException
{
    /**
     * The chunk's bytes could not be published: none of them count, and the stream keeps its last boundary.
     */
    public static function forChunk(FilePath $chunk, string $bytes, Throwable $cause): self
    {
        $wanted = strlen($bytes);

        return new self(
            "Output storage failed at {$chunk->label()}: 0 of {$wanted} bytes were written.",
            previous: $cause,
        );
    }
}
