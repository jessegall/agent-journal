<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Contracts\Refusals;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Sessions\Enums\ResumeRefusal;
use App\Deprecated\Sessions\Enums\StartPreflightRefusal;
use App\Deprecated\Sessions\Enums\StartRefusalType;
use App\Deprecated\Sessions\Enums\StartUnavailableReason;

/**
 * A start refused with a stable reason code, which the start's record keeps as its receipt after the rollback.
 *
 * @deprecated
 */
interface StartRefusal extends CommandRefusal
{
    /**
     * Why the start was refused, for a caller that distinguishes the reasons.
     */
    public function reason(): StartRefusalType|StartPreflightRefusal|ResumeRefusal|StartUnavailableReason;
}
