<?php

declare(strict_types=1);

namespace Tests\Fixtures\BackgroundWork;

use App\Engine\Background\Contracts\BackgroundWork;
use Override;
use RuntimeException;

/**
 * Work that fails in every round.
 */
final readonly class FailingWork implements BackgroundWork
{
    #[Override]
    public function run(): void
    {
        throw new RuntimeException('This work fails.');
    }

    #[Override]
    public function stop(): void {}
}
