<?php

declare(strict_types=1);

namespace Domain\TestExtension\Jobs;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Delegation\Contracts\DelegationApi;
use Domain\Delegation\DelegationDomain;
use Domain\Profiles\ProfilesDomain;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Dispatches a review for the agent that owns the work, using the key saved by the extension.
 */
#[RequiresOptionalDomain(DelegationDomain::class)]
#[RequiresOptionalDomain(ProfilesDomain::class)]
final class DispatchWork implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $parentActorId,
        public readonly string $profileId,
        public readonly string $requestKey,
    ) {}

    /**
     * Gives the review to a child of the named agent.
     */
    public function handle(DelegationApi $delegation): void
    {
        $delegation->dispatchFor(
            $this->parentActorId,
            $this->profileId,
            'Review changes',
            'Review the latest changes.',
            $this->requestKey,
        );
    }
}
