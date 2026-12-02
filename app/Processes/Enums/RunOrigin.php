<?php

declare(strict_types=1);

namespace App\Processes\Enums;

/**
 * Where a run runs: on its host through the runner, or watched, as one docker exec an agent started with
 * start_process in its own container.
 */
enum RunOrigin: string
{
    case Host = 'host';
    case Watched = 'watched';
}
