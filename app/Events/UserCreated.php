<?php

declare(strict_types=1);

namespace App\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * A user was created, such as the first one at setup.
 */
final readonly class UserCreated implements BusMessage
{
    public function __construct(public string $userId) {}
}
