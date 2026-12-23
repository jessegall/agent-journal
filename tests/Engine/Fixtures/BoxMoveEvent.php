<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\HeardInPlace;
use App\Engine\Records\Attributes\PlacedIn;

/**
 * Every event of the test domain that moves something from one box to others, which pages hear only at those boxes.
 */
#[HeardInPlace]
#[PlacedIn(Box::class, 'fromBoxId')]
#[PlacedIn(Box::class, 'toBoxIds')]
interface BoxMoveEvent extends BusMessage {}
