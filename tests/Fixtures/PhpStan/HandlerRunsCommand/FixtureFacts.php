<?php

declare(strict_types=1);

namespace Tests\Fixtures\PhpStan\HandlerRunsCommand;

use App\States\Contracts\Events\Event;

/**
 * A facade like the publisher that went: it would send a fact after the commit by hand.
 */
final readonly class FixtureFacts
{
    public function publishAfterCommit(Event $fact): void {}
}
