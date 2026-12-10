<?php

declare(strict_types=1);

namespace App\Messages\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Support\Exceptions\Concerns\ThrowsLater;
use RuntimeException;

/**
 * One public answer for an upload that does not exist, is another actor's, or a message already carries.
 *
 * @deprecated
 */
final class UploadUnavailable extends RuntimeException implements CommandRefusal
{
    /**
     * @use ThrowsLater<UploadUnavailable>
     */
    use ThrowsLater;

    public static function forId(string $uploadId): self
    {
        return new self("Upload {$uploadId} is not available.");
    }
}
