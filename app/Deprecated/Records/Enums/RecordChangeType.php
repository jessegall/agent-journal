<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Enums;

use DateTimeInterface;

/**
 * Whether a record was made in a window, or made before it and changed in it.
 *
 * @deprecated
 */
enum RecordChangeType: string
{
    case Created = 'created';
    case Changed = 'changed';

    /**
     * The change a record shows within a window: made in it, or only changed in it.
     */
    public static function within(DateTimeInterface $createdAt, DateTimeInterface $from): self
    {
        if (self::wasCreatedDuringWindow($createdAt, $from)) {
            return self::Created;
        }

        return self::Changed;
    }

    private static function wasCreatedDuringWindow(DateTimeInterface $createdAt, DateTimeInterface $from): bool
    {
        return $createdAt >= $from;
    }
}
