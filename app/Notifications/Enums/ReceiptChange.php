<?php

declare(strict_types=1);

namespace App\Notifications\Enums;

/**
 * What a change does to one notification receipt.
 */
enum ReceiptChange: string
{
    case MarkRead = 'mark-read';
    case Hide = 'hide';
}
