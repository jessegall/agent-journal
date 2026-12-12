<?php

declare(strict_types=1);

namespace Domain\Integrations\Dtos;

use App\Engine\Data\JournalDto;

/**
 * Who a GitHub token belongs to and where it lies sealed.
 */
final class SealedGithubToken extends JournalDto
{
    public function __construct(
        public readonly GithubIdentity $identity,
        public readonly string $reference,
    ) {}
}
