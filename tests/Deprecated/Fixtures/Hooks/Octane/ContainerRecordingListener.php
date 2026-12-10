<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks\Octane;

use App\Deprecated\Bus\CurrentTransaction;

/**
 * A class listener that records the running command it was built with, a service scoped to each request.
 */
final class ContainerRecordingListener
{
    public static CurrentTransaction|null $currentTransaction = null;

    public function __construct(CurrentTransaction $currentTransaction)
    {
        self::$currentTransaction = $currentTransaction;
    }

    public function handle(): void {}
}
