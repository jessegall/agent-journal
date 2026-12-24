<?php

declare(strict_types=1);

namespace Domain\Integrations\Jobs;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Concerns\DocksNewRecord;
use Domain\Integrations\Models\IntegrationProposal;
use Override;

/**
 * Docks a proposed integration in the chat of the user who decides about it.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class DockNewIntegrationProposal implements Job
{
    use DocksNewRecord;

    public function __construct(public string $proposalId) {}

    /**
     * The proposal.
     */
    #[Override]
    protected function record(): RecordReference
    {
        return RecordReference::to(IntegrationProposal::class, $this->proposalId);
    }
}
