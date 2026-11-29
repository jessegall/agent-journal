<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks\Octane;

use App\Bus\OpenCommandTransaction;

/**
 * A class listener that records the running command it was built with, a service scoped to each request.
 */
final class ContainerRecordingListener
{
    public static OpenCommandTransaction|null $openTransaction = null;

    public function __construct(OpenCommandTransaction $openTransaction)
    {
        self::$openTransaction = $openTransaction;
    }

    public function handle(): void {}
}
