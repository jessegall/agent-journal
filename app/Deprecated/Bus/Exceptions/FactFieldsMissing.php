<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Exceptions;

use RuntimeException;

/**
 * @deprecated
 */
final class FactFieldsMissing extends RuntimeException
{
    public static function forDelivery(string $id): self
    {
        return new self("Fact delivery {$id} is missing its fields.");
    }
}
