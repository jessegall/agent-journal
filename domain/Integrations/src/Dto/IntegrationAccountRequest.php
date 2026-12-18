<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;

/**
 * The answer to an agent that requests an account of a service: the account's number, the link it hands to a user who
 * signs in, who the account is for, and what to say to them.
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
