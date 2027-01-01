<?php

declare(strict_types=1);

namespace Domain\Demos\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\Attributes\PlacedIn;
use Domain\Demos\Models\Demo;

/**
 * What a demo shows changed.
 */
#[PlacedIn(Demo::class, 'demoId')]
interface DemoEvent extends BusMessage {}
