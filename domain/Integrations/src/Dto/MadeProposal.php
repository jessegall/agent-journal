<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;

/**
 * A proposal an agent just made, with the actions of the spec that were left out of it, which are kept nowhere.
 */
final class MadeProposal extends JournalDto
{
    /**
     * @param  string  $proposalId
     * @param  list<LeftOutAction>  $leftOut
     */
    public function __construct(
        public readonly string $proposalId,
        public readonly array $leftOut,
    ) {}
}
