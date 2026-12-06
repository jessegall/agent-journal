<?php

declare(strict_types=1);

namespace App\Http\Events;

use App\Http\HttpEntity;
use App\States\Contracts\Events\Event;

/**
 * A fact about pages and views open in a browser: every event of that subject implements it, so a listener typed on it
 * receives them all.
 */
interface WebEvent extends Event, HttpEntity {}
