<?php

declare(strict_types=1);

namespace App\Engine\States\Contracts;

/**
 * A state that answers a stop with a StopReminder or with nothing. After a reminder of a state above it, only states of
 * this kind still get the stop, so the agent reads every reminder at once and the others wait for the next stop.
 */
interface RemindsAtStop {}
