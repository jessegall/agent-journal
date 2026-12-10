<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver\Enums;

/**
 * How a read locks the records it finds until its transaction ends: for update, sharing only their keys so a delete
 * waits, or for update while skipping the ones another worker holds.
 *
 * @deprecated
 */
enum ReadLock: string
{
    case Update = 'for update';
    case KeyShare = 'for key share';
    case SkipLocked = 'for update skip locked';

    /**
     * The lock a record's relationships are read under when the record itself was read under this one: the same,
     * except that a record claimed by skipping held ones reads what belongs to it for update, skipping none.
     */
    public function ofRelated(): self
    {
        if ($this === self::SkipLocked) {
            return self::Update;
        }

        return $this;
    }
}
