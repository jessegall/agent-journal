<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * A period of an actor's work ended with its result.
 */
final readonly class WorkScopeClosed implements BusMessage
{
    public function __construct(
        public string $workScopeId,
        public string $actorId,
        public string $subject,
    ) {}
}
