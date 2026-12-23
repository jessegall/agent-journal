<?php

declare(strict_types=1);

namespace Domain\Plans\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts\AgentNotice;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Plans\Models\Plan;
use Override;

/**
 * Delivers the plan state's notice to its recipient.
 */
final readonly class HandPlanNotice implements AgentNotice, Job
{
    public function __construct(public string $agentActorId, public string $planId, public string $line) {}

    /**
     * Passes the notice to the agent's delivery mechanism.
     */
    public function handle(AgentsApi $agents): void
    {
        $agents->startWith($this);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actorId(): string
    {
        return $this->agentActorId;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function source(): string
    {
        return RecordReference::to(Plan::class, $this->planId)->toText();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function text(): string
    {
        return $this->line;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function messageInboxId(): Option
    {
        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function messageVersion(): Option
    {
        return new None();
    }
}
