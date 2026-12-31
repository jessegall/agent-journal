<?php

declare(strict_types=1);

namespace Tests\Fixtures\TurnLineJobs;

use App\Engine\Sessions\TurnQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;

#[Connection(TurnQueue::CONNECTION)]
final class DustShelves implements ShouldQueue {}
