<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\States\Contracts\KnownFrameReader;
use Domain\Core\Agents\Contracts;
use Domain\Core\Agents\States\HeldNoticesState;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * Whether anything still waits for an agent, by what its held notices say.
 */
#[Scoped]
final readonly class WaitingNewsReader implements Contracts\WaitingNewsReader
{
    public function __construct(private KnownFrameReader $frames) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(string $actorId): bool
    {
        return array_any(
            $this->frames->heldBy(HeldNoticesState::class, [$actorId]),
            static fn (HeldNoticesState $held): bool => $held->hasReasonToWake(),
        );
    }
}
