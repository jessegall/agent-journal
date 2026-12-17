<?php

declare(strict_types=1);

namespace Domain\Chat\Dto;

use App\Engine\Data\JournalDto;

/**
 * The record types that have a card, as the journal's record cards say: only cards of these count among a chat's open
 * cards.
 */
final class CardedRecordTypes extends JournalDto
{
    /**
     * @param  list<string>  $types
     */
    public function __construct(
        public readonly array $types,
    ) {}
}
