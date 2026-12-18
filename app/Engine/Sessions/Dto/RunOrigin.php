<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

use App\Engine\Domains\Concerns\ComparesInstances;
use App\Engine\Domains\Contracts\InstanceComparator;
use App\Engine\Sessions\Models\DriverRun;
use Override;

/**
 * The run a request came from: its id, its actor and the record it works for.
 */
final readonly class RunOrigin implements InstanceComparator
{
    use ComparesInstances;

    public function __construct(public string $runId, public string $actorId, public string $subject) {}

    /**
     * Where the run works: its own id, its actor and its subject.
     */
    public static function of(DriverRun $run): self
    {
        return new self($run->id, $run->actor_id, $run->subject);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function equals(InstanceComparator $other): bool
    {
        return $other instanceof self
            && $this->runId === $other->runId
            && $this->actorId === $other->actorId
            && $this->subject === $other->subject;
    }
}
