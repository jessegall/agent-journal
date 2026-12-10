<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Events;

use App\Deprecated\States\Contracts\Events\Event;

/**
 * A fact about shares and the gateway that serves them: every event of that subject implements it, so a listener typed
 * on it receives them all.
 *
 * @deprecated
 */
interface ShareEvent extends Event {}
