<?php

declare(strict_types=1);

namespace Tests\Fixtures\ForeignMessages\Domain\Lamps\Exceptions;

use RuntimeException;

/**
 * The refusal of a fixture lamp.
 */
final class LampRefused extends RuntimeException
{
    /**
     * The refusal of a lamp that is broken.
     */
    public static function broken(): self
    {
        return new self('broken');
    }
}
