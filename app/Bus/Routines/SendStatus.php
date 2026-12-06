<?php

declare(strict_types=1);

namespace App\Bus\Routines;

enum SendStatus: string
{
    case Unsent = 'unsent';
    case Sending = 'sending';
    case Reconciled = 'reconciled';
}
