<?php

declare(strict_types=1);

namespace Domain\Profiles\Events;

use App\Profiles\ProfileEntity;
use App\States\Contracts\Events\Event;

/**
 * Something happened to a profile or a run of one.
 */
interface ProfileEvent extends Event, ProfileEntity {}
