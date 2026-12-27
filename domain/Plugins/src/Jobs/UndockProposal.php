<?php

declare(strict_types=1);

namespace Domain\Plugins\Jobs;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Plugins\Models\PluginProposal;

/**
 * Takes the cards of a proposal that ended out of the docks.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class UndockProposal implements Job
{
    public function __construct(public string $proposalId) {}

    /**
     * Closes every card of the proposal.
     */
    public function handle(ChatApi $chat): void
    {
        $chat->undockRecord(RecordReference::to(PluginProposal::class, $this->proposalId));
    }
}
