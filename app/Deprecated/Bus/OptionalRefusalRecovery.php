<?php

declare(strict_types=1);

namespace App\Deprecated\Bus;

use App\Deprecated\Bus\Contracts\Refusals\RefusalRecovery;
use App\Deprecated\Processes\Data\RecoveryCall;
use Throwable;

/**
 * @deprecated
 */
final readonly class OptionalRefusalRecovery implements RefusalRecovery
{
    private RefusalRecovery|null $failure;

    public function __construct(Throwable $failure)
    {
        $this->failure = $failure instanceof RefusalRecovery ? $failure : null;
    }

    public function recovery(): RecoveryCall|null
    {
        return $this->failure?->recovery();
    }
}
