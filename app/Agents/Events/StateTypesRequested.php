<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Bus\Contracts\Events\RepliedAtOnce;
use App\Bus\Results\DefersUntilCommit;
use App\States\StateCatalog\Registration\Contracts\StateRegistration;

/**
 * Raised while collecting state declarations: a domain listener registers its own state types here, at
 * once, through the limited registration it is handed.
 */
final readonly class StateTypesRequested implements HookEvent, RepliedAtOnce
{
    use DefersUntilCommit;

    public function __construct(public StateRegistration $registry) {}
}
