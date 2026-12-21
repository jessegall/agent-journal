<?php

declare(strict_types=1);

namespace App\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * A user was deleted by an owner, who gets what only that user had.
 */
final readonly class UserDeleted implements BusMessage
{
    public function __construct(public string $userId, public string $ownerId) {}
}
