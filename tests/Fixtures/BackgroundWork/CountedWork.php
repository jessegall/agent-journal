<?php

declare(strict_types=1);

namespace Tests\Fixtures\BackgroundWork;

use App\Engine\Background\Contracts\BackgroundWork;
use Override;

/**
 * Work that counts its rounds and its ends in the counts of the test.
 */
final readonly class CountedWork implements BackgroundWork
{
    public function __construct(private WorkCounts $counts) {}

    #[Override]
    public function run(): void
    {
        $this->counts->rounds++;
    }

    #[Override]
    public function stop(): void
    {
        $this->counts->ends++;
    }
}
