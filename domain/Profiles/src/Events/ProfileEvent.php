<?php

declare(strict_types=1);

namespace Domain\Profiles\Events;

use App\States\Contracts\Events\Event;
use Domain\Profiles\ProfileEntity;

/**
 * Something happened to a profile or a run of one.
 */
interface ProfileEvent extends Event, ProfileEntity {}
