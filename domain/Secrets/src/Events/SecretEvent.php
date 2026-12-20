<?php

declare(strict_types=1);

namespace Domain\Secrets\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to a secret.
 */
interface SecretEvent extends BusMessage
{
    /**
     * The id of the secret the event is about.
     */
    public string $secretId { get; }

    /**
     * The id of the actor it belongs to.
     */
    public string $actorId { get; }
}
