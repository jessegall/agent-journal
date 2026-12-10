<?php

declare(strict_types=1);

namespace EngineTests\Fixtures;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Every event of the test domain's shelves.
 */
interface ShelfEvent extends BusMessage {}
