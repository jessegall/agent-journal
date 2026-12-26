<?php

declare(strict_types=1);

namespace Domain\Delegation\Automation;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\States\Contracts\KnownFrameReader;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Contracts\RunWaiterSource;
use Domain\Delegation\States\StartChildState;
use Override;

/**
 * Provides the actors waiting for a run to start their requested agent.
 */
#[RequiresOptionalDomain(AutomationDomain::class)]
final readonly class StartAgentWaiters implements RunWaiterSource
{
    public function __construct(private KnownFrameReader $frames) {}

    #[Override]
    public function actorIdsFor(array $runIds): array
    {
        $values = array_map(static fn (string $id): array => ['requestId' => $id], $runIds);

        return $this->frames->holdersMatching(StartChildState::class, $values);
    }
}
