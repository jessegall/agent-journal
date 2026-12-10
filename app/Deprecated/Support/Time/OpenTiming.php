<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Time;

use App\Deprecated\Support\Time\Contracts\VerificationTiming;
use App\Deprecated\Support\Time\Dtos\TimingVerdict;

/**
 * Core's timing without plans: a test or check may always run.
 *
 * @deprecated
 */
final readonly class OpenTiming implements VerificationTiming
{
    public function forCaller(): TimingVerdict
    {
        return TimingVerdict::allowed();
    }
}
