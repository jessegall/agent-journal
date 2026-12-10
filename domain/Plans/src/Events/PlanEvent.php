<?php

declare(strict_types=1);

namespace Domain\Plans\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to a plan, its phases or their tasks.
 */
interface PlanEvent extends BusMessage {}
