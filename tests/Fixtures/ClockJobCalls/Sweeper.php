<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClockJobCalls;

use App\Engine\Domains\Attributes\RunEvery;

#[RunEvery(1)]
final class Sweeper
{
    public function handle(): void {}
}
