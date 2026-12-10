<?php

declare(strict_types=1);

namespace App\Support\Reads\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Support\Exceptions\Concerns\ThrowsLater;
use RuntimeException;

/**
 * A text version that does not exist or is not published.
 *
 * @deprecated
 */
final class TextVersionUnavailable extends RuntimeException implements CommandRefusal
{
    /**
     * @use ThrowsLater<TextVersionUnavailable>
     */
    use ThrowsLater;

    public static function named(string $version): self
    {
        return new self("Version {$version} of this text does not exist or is not published.");
    }
}
