<?php

declare(strict_types=1);

namespace App\Engine\Shell\Contracts;

use App\Engine\Options\Option;
use App\Engine\Sessions\Models\DriverRun;

/**
 * Says which runs may not start a background process.
 */
interface ProcessRefusalSource
{
    /**
     * Why the run may not start one; none when it may.
     *
     * @param  DriverRun  $run
     * @return Option<string>
     */
    public function refusalFor(DriverRun $run): Option;
}
