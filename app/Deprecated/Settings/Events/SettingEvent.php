<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Events;

use App\Deprecated\States\Contracts\Events\Event;

/**
 * A fact about settings: every event of that subject implements it, so a listener typed on it receives them all.
 *
 * @deprecated
 */
interface SettingEvent extends Event {}
