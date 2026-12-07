<?php

declare(strict_types=1);

namespace App\Bus\Routines\Enums;

enum EntryStatus: string
{
    case Pending = 'pending';
    case Completed = 'completed';
    case Blocked = 'blocked';
    case Discharged = 'discharged';
}
