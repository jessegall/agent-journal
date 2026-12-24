<?php

declare(strict_types=1);

namespace App\Engine\Records\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;

/**
 * Something changed in with whom a record is shared.
 */
#[PlacedIn(property: 'record')]
interface RecordShareEvent extends BusMessage {}
