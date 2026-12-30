<?php

declare(strict_types=1);

namespace App\Engine\Records\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;

/**
 * Something changed in with whom a record is shared. It happens in the record and in each actor or project that gets or
 * loses it by the share.
 */
#[PlacedIn(property: 'record')]
#[PlacedIn(property: 'audiences')]
interface RecordShareEvent extends BusMessage {}
