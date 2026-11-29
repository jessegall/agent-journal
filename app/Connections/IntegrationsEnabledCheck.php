<?php

declare(strict_types=1);

namespace App\Connections;

use App\Access\Contracts\VisibilityCheck;
use App\Actors\Contracts\Actor;
use App\Hosts\Contracts\HostOperatorAccess;
use Illuminate\Container\Attributes\Config;

/**
 * Shows the Integrations page to the journal's operator, and only once integrations are switched on.
 */
final readonly class IntegrationsEnabledCheck implements VisibilityCheck
{
    public function __construct(
        private HostOperatorAccess $access,
        #[Config('journal.integrations.enabled')]
        private bool $isEnabled,
    ) {}

    public function allows(Actor $actor): bool
    {
        return $this->isEnabled && $this->access->isGranted();
    }
}
