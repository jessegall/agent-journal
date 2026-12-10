<?php

declare(strict_types=1);

namespace App\Deprecated\States\Contracts\Work;

/**
 * A state that keeps its agent from new work while it is live, such as the hold a user's Stop puts on it: no turn
 * opens and no retry runs until the state is done.
 *
 * @deprecated
 */
interface WorkHold {}
