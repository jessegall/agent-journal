<?php

declare(strict_types=1);

namespace App\Notifications\Dtos;

use Spatie\LaravelData\Dto;

/**
 * The newest receipt number of the list the actor saw: receipts after it stay unread.
 */
final class NotificationWatermark extends Dto
{
    public function __construct(public readonly int $through) {}
}
