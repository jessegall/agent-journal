<?php

declare(strict_types=1);

namespace App\Bus\Results;

use App\Bus\Contracts\Command;
use App\States\Contracts\Events\Event;

/**
 * A result part that publishes a fact or dispatches a child command after commit.
 */
final readonly class AfterCommit
{
    /**
     * @param  Event|Command<mixed>  $effect
     */
    public function __construct(public Event|Command $effect) {}
}
