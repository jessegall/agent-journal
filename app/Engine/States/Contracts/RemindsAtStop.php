<?php

declare(strict_types=1);

namespace App\Engine\States\Contracts;

/**
 * A state that answers a stop with a StopReminder or with nothing. Once a state above it reminded the agent, only the
 * states of this kind are still asked, so the agent reads every reminder at once and the others wait for the next stop.
 */
interface RemindsAtStop {}
