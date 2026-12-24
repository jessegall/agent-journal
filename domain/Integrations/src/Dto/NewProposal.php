<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;
use Domain\Integrations\Data\ServiceReadingData;

/**
 * What a proposal is made with: who decides in which chat, and what the agent proposes.
 */
final class NewProposal extends JournalDto
{
    /**
     * @param  string  $deciderActorId
     * @param  string  $inboxId  the chat of the user the proposal is shown in
     * @param  string  $name
     * @param  string  $reason
     * @param  ServiceReadingData  $reading
     */
    public function __construct(
        public readonly string $deciderActorId,
        public readonly string $inboxId,
        public readonly string $name,
        public readonly string $reason,
        public readonly ServiceReadingData $reading,
    ) {}
}
