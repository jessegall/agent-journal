<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to the volumes of the installation.
 */
interface VolumeEvent extends BusMessage {}
