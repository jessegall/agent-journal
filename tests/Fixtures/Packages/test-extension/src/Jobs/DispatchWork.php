<?php

declare(strict_types=1);

namespace Domain\TestExtension\Jobs;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Delegation\Contracts\DelegationApi;
use Domain\Delegation\DelegationDomain;
use Domain\Profiles\ProfilesDomain;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Dispatches a review for the agent that owns the work, using the key saved by the extension, in the project and at the
 * commit it names when it names them.
 */
#[RequiresOptionalDomain(DelegationDomain::class)]
#[RequiresOptionalDomain(ProfilesDomain::class)]
final class DispatchWork implements ShouldQueue
{
    use Queueable;

    /**
     * @param  string  $parentActorId
     * @param  string  $profileId
     * @param  string  $requestKey
     * @param  Option<string>  $project  none for the project of the parent
     * @param  Option<string>  $commit  none for where the parent stands
     */
    public function __construct(
        public readonly string $parentActorId,
        public readonly string $profileId,
        public readonly string $requestKey,
        public readonly Option $project = new None(),
        public readonly Option $commit = new None(),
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
            project: $this->project,
            commit: $this->commit,
        );
    }
}
