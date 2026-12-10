<?php

declare(strict_types=1);

namespace Domain\Profiles\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to a profile.
 */
interface ProfileEvent extends BusMessage {}
