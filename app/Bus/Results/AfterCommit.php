<?php

declare(strict_types=1);

namespace App\Bus\Results;

use App\Bus\Contracts\Command;
use App\States\Contracts\Events\Event;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * A result part that publishes a fact, runs a child command or queues a job after commit.
 */
final readonly class AfterCommit
{
    /**
     * @param  Event|Command<mixed>|ShouldQueue  $effect
     */
    public function __construct(public Event|Command|ShouldQueue $effect) {}

    public static function job(ShouldQueue $job): self
    {
        return new self($job);
    }
}
