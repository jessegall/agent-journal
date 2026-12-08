<?php

declare(strict_types=1);

namespace App\Notifications\Dtos\Support;

use App\Actors\ActorReference;

/**
 * The notification scope a caller asks for: its key and its recipient.
 */
final readonly class RecipientScopeSelection
{
    public function __construct(public string $key, public ActorReference $recipient) {}
}
