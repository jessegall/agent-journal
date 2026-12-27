<?php

declare(strict_types=1);

namespace Domain\Plugins\Jobs;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Concerns\DocksNewRecord;
use Domain\Plugins\Models\PluginProposal;
use Override;

/**
 * Shows a plugin an agent proposed in the chat it works in, and docks its card there.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class DockCreatedProposal implements Job
{
    use DocksNewRecord;

    public function __construct(public string $proposalId) {}

    /**
     * The new proposal.
     */
    #[Override]
    protected function record(): RecordReference
    {
        return RecordReference::to(PluginProposal::class, $this->proposalId);
    }
}
