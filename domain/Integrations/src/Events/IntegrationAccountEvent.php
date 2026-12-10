<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to an integration account.
 */
interface IntegrationAccountEvent extends BusMessage {}
