<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Every event of the test domain's boxes.
 */
interface BoxEvent extends BusMessage {}
