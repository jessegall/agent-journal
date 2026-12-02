<?php

declare(strict_types=1);

namespace App\Support\Time;

use App\Support\Time\Contracts\VerificationTiming;
use App\Support\Time\Data\TimingVerdict;

/**
 * Core's timing without plans: a test or check may always run.
 */
final readonly class OpenTiming implements VerificationTiming
{
    public function forCaller(): TimingVerdict
    {
        return TimingVerdict::allowed();
    }
}
