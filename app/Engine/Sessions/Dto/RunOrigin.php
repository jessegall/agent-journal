<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

use App\Engine\Domains\Concerns\ComparesInstances;
use App\Engine\Domains\Contracts\InstanceComparator;
use Override;

/**
 * The run a request came from: its id, its actor and the record it works for.
 */
final readonly class RunOrigin implements InstanceComparator
{
    use ComparesInstances;

    public function __construct(public string $runId, public string $actorId, public string $subject) {}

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
