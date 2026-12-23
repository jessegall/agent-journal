<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use App\Engine\Records\Attributes\RecordScoped;

/**
 * Every event of the test domain that moves something from one box to others, which pages listen to only at those boxes.
 */
#[RecordScoped]
#[PlacedIn(Box::class, 'toBoxIds')]
#[PlacedIn(Box::class, 'fromBoxId')]
interface BoxMoveEvent extends BusMessage {}
