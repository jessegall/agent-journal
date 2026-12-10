<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications\Dtos;

use Spatie\LaravelData\Dto;

/**
 * One notification receipt, by its id.
 *
 * @deprecated
 */
final class NotificationReceiptReference extends Dto
{
    public function __construct(public readonly string $receiptId) {}
}
