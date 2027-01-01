<?php

declare(strict_types=1);

namespace Tests\Fixtures\BackgroundWork;

use App\Engine\Background\Contracts\BackgroundWork;
use App\Engine\Sharing\PublicLinks;
use Override;

/**
 * Work that notes in the counts of the test whether public links are on.
 */
final readonly class LinkWork implements BackgroundWork
{
    public function __construct(private WorkCounts $counts, private PublicLinks $links) {}

    #[Override]
    public function run(): void
    {
        $this->counts->hasLinks = $this->links->areOn();
    }

    #[Override]
    public function stop(): void
    {
        // Nothing of it stays behind.
    }
}
