<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

use App\States\Contracts\Events\Event;
use Domain\Integrations\IntegrationEntity;

/**
 * A fact of the Integrations domain, about connected accounts or GitHub CLI handovers: every event of the domain
 * implements it, so a listener typed on it listens to all.
 */
interface IntegrationEvent extends Event, IntegrationEntity {}
