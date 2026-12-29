<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Engine\Drivers\DisposableAgents\Reply;

/**
 * A reply that holds a list of itself without an end.
 */
final class NestingReply extends Reply
{
    /**
     * @param  list<NestingReply>  $replies
     */
    public function __construct(public readonly array $replies) {}
}
