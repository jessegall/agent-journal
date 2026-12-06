<?php

declare(strict_types=1);

namespace App\Support\Resolver\Enums;

/**
 * How a read locks the records it finds until its transaction ends: for update, sharing only their keys so a delete
 * waits, or for update while skipping the ones another worker holds.
 */
enum ReadLock: string
{
    case Update = 'for update';
    case KeyShare = 'for key share';
    case SkipLocked = 'for update skip locked';
}
