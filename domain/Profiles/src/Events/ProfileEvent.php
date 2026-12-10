<?php

declare(strict_types=1);

namespace Domain\Profiles\Events;

use App\Deprecated\States\Contracts\Events\Event;

/**
 * Something happened to a profile or a run of one.
 *
 * @deprecated
 */
interface ProfileEvent extends Event {}
