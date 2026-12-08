<?php

declare(strict_types=1);

namespace App\Notifications\Dtos\Support;

/**
 * The notification record a caller asks for, by its key.
 */
final readonly class NotificationKeySelection
{
    public function __construct(public string $key) {}
}
