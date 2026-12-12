<?php

declare(strict_types=1);

namespace App\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * A user changed, such as turning two-step sign-in on.
 */
final readonly class UserUpdated implements BusMessage
{
    public function __construct(public string $userId) {}
}
