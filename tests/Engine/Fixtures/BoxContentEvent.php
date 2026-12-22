<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;

/**
 * Every event that happens inside one box of the test domain.
 */
#[PlacedIn(Box::class, 'boxId')]
interface BoxContentEvent extends BusMessage {}
