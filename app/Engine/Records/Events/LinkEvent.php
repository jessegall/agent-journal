<?php

declare(strict_types=1);

namespace App\Engine\Records\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to a link between two records.
 */
interface LinkEvent extends BusMessage {}
