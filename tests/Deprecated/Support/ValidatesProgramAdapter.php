<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support;

use App\Deprecated\Drivers\Contracts\DriverAdapter;
use Tests\Deprecated\Support\ValidatesProgramFixtures;

/**
 * What the test of one driver's adapter checks beside its fixtures: that it reports no actual model.
 */
trait ValidatesProgramAdapter
{
    use ValidatesProgramFixtures;

    abstract private function adapter(): DriverAdapter;

    public function test_no_actual_model_is_reported(): void
    {
        $this->assertFalse($this->adapter()->capabilities()->reportsActualModel);
    }
}
