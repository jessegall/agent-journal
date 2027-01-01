<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use Domain\Integrations\Enums\RepositoryAnswer;

/**
 * How a line of a chat's list that needs the account of somebody else stands.
 */
final class LentRepository extends JournalDto
{
    /**
     * @param  string  $ownerActorId  whose account it needs
     * @param  bool  $isOpen  whether the chat opens the repository to that account
     * @param  bool  $isAsked  whether that user was asked for it in the chat
     * @param  Option<RepositoryAnswer>  $answer  none when nobody asked
     */
    public function __construct(
        public readonly string $ownerActorId,
        public readonly bool $isOpen,
        public readonly bool $isAsked,
        public readonly Option $answer,
    ) {}
}
