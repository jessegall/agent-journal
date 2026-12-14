<?php

declare(strict_types=1);

namespace App\Engine\Projects\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * An event of the folder an agent keeps its files in while it works in no project.
 */
interface ScratchVolumeEvent extends BusMessage {}
