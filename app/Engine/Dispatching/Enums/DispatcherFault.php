<?php

declare(strict_types=1);

namespace App\Engine\Dispatching\Enums;

/**
 * Why a dispatcher is set aside for a while.
 */
enum DispatcherFault: string
{
    case ReceiptMissing = 'receipt_missing';
    case Broke = 'broke';
}
