<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Events;

use App\Deprecated\States\Contracts\Events\Event;

/**
 * A fact about pages and views open in a browser: every event of that subject implements it, so a listener typed on it
 * receives them all.
 *
 * @deprecated
 */
interface WebEvent extends Event {}
