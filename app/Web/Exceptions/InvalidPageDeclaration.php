<?php

declare(strict_types=1);

namespace App\Web\Exceptions;

use App\Exceptions\ClientDeclarationError;

/**
 * A page slot that the application refuses to start with.
 */
final class InvalidPageDeclaration extends ClientDeclarationError
{
    public static function recordSlotWithoutParameter(string $slot): self
    {
        return new self(
            sprintf(
                'Slot %s takes a record, so it must name the route parameter of its page that holds the record; declare it with Slot::record.',
                $slot,
            ),
        );
    }
}
