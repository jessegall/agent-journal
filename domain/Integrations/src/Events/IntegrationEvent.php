<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

use App\Deprecated\States\Contracts\Events\Event;

/**
 * A fact of the Integrations domain, about connected accounts or GitHub CLI handovers: every event of the domain
 * implements it, so a listener typed on it listens to all.
 *
 * @deprecated
 */
interface IntegrationEvent extends Event {}
