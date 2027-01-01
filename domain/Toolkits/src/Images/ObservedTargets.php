<?php

declare(strict_types=1);

namespace Domain\Toolkits\Images;

use Domain\Toolkits\Dto\TargetObservation;

/**
 * The drivers' targets one pass over the images saw, each observed once.
 */
final class ObservedTargets
{
    /**
     * @var array<string, TargetObservation>
     */
    private array $seen = [];

    public function __construct(private readonly BuildTargetResolver $targets) {}

    /**
     * The driver's target as the pass saw it first.
     */
    public function of(string $providerKey): TargetObservation
    {
        return $this->seen[$providerKey] ??= $this->targets->observe($providerKey);
    }
}
