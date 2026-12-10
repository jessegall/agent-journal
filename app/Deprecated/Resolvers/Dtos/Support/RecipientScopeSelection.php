<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Dtos\Support;

use App\Deprecated\Actors\ActorReference;

/**
 * The notification scope a caller asks for: its key and its recipient.
 *
 * @deprecated
 */
final readonly class RecipientScopeSelection
{
    public function __construct(public string $key, public ActorReference $recipient) {}
}
