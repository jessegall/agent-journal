<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Reads\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Support\Exceptions\Concerns\ThrowsLater;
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
