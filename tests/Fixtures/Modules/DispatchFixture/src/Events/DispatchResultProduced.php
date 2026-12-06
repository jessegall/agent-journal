<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\DispatchFixture\Events;

use App\Bus\Results\DefersUntilCommit;
use App\States\Contracts\Events\Event;

/**
 * One card of a deal; a handler yields it as an AfterCommit part, so it is published after the commit.
 */
final readonly class DispatchResultProduced implements Event
{
    use DefersUntilCommit;

    public function __construct(public string $card) {}
}
