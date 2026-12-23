<?php

declare(strict_types=1);

namespace App\Engine\Records\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;

/**
 * Something happened to a link between two records.
 */
#[PlacedIn(property: 'source')]
#[PlacedIn(property: 'target')]
interface LinkEvent extends BusMessage {}
