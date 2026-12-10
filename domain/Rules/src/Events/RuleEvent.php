<?php

declare(strict_types=1);

namespace Domain\Rules\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to a rule.
 */
interface RuleEvent extends BusMessage {}
