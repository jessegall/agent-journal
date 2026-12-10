<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to a project.
 */
interface ProjectEvent extends BusMessage {}
