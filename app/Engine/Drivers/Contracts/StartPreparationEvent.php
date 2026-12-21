<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something the start of an agent may wait for is ready, moved on or failed, such as its image or its folder.
 */
interface StartPreparationEvent extends BusMessage {}
