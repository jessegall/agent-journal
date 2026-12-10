<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications\Enums;

/**
 * What a change does to one notification receipt.
 *
 * @deprecated
 */
enum ReceiptChange: string
{
    case MarkRead = 'mark-read';
    case Hide = 'hide';
}
