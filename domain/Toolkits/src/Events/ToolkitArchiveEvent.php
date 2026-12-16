<?php

declare(strict_types=1);

namespace Domain\Toolkits\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to the check of a release archive.
 */
interface ToolkitArchiveEvent extends BusMessage {}
