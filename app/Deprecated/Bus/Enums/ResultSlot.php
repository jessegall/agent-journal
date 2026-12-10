<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Enums;

/**
 * Where a handler's part stands: yielded while it runs, returned at its end, the business result inside a
 * HandlerAnswer, or work it declared with then() for the end of the attempt.
 *
 * @deprecated
 */
enum ResultSlot
{
    case Yielded;
    case Returned;
    case Business;
    case Deferred;

    /**
     * Whether a hook control may come back in this slot: never as a deferred effect or a business result.
     */
    public function acceptsControl(): bool
    {
        return match ($this) {
            self::Deferred, self::Business => false,
            default => true,
        };
    }

    /**
     * Whether a value in this slot is the command's result.
     */
    public function givesResult(): bool
    {
        return match ($this) {
            self::Returned, self::Business => true,
            default => false,
        };
    }
}
