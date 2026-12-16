<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

use App\Engine\Sessions\Models\DriverRun;

/**
 * The run a request came from: its id, its actor and the record it works for.
 */
final readonly class RunOrigin
{
    public function __construct(public string $runId, public string $actorId, public string $subject) {}

    /**
     * Where the run works: its own id, its actor and its subject.
     */
    public static function of(DriverRun $run): self
    {
        return new self($run->id, $run->actor_id, $run->subject);
    }

    /**
     * Whether the other origin names the same run, actor and subject.
     */
    public function isSameAs(self $other): bool
    {
        return $this->runId === $other->runId
            && $this->actorId === $other->actorId
            && $this->subject === $other->subject;
    }
}
