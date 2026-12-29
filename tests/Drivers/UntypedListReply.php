<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Engine\Drivers\DisposableAgents\Reply;

/**
 * A reply with a list whose items have no type.
 */
final class UntypedListReply extends Reply
{
    /**
     * @param  array<int, mixed>  $points
     */
    public function __construct(public readonly array $points) {}
}
