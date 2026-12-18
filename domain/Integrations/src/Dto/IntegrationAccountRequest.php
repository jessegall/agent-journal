<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;

/**
 * What an agent is told when it asks for an account of a service: the account's number, the link it hands to a person
 * who signs in, who the account is for, and what to tell them.
 */
final class IntegrationAccountRequest extends JournalDto
{
    public function __construct(
        public readonly int $number,
        public readonly string $service,
        public readonly string $href,
        public readonly string $recipient,
        public readonly string $note,
    ) {}
}
