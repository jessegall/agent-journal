<?php

declare(strict_types=1);

namespace App\Engine\Projects\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to what is left of a deleted project.
 */
interface ProjectLeftoverEvent extends BusMessage {}
