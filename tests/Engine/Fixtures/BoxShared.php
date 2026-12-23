<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

/**
 * A box was shared with some actors; only their stacks get it.
 */
final readonly class BoxShared implements BoxEvent
{
    /**
     * @param  list<string>  $receiverIds
     */
    public function __construct(public array $receiverIds) {}
}
