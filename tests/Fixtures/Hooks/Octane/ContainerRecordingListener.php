<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks\Octane;

use App\Bus\TransactionHolder;

/**
 * A class listener that records the running command it was built with, a service scoped to each request.
 */
final class ContainerRecordingListener
{
    public static TransactionHolder|null $holder = null;

    public function __construct(TransactionHolder $holder)
    {
        self::$holder = $holder;
    }

    public function handle(): void {}
}
