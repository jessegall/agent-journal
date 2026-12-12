<?php

declare(strict_types=1);

namespace Domain\Integrations\Dtos;

use App\Engine\Data\JournalDto;
use App\Engine\Records\Attributes\ExternalId;

/**
 * Who GitHub says a token belongs to.
 */
final class GithubIdentity extends JournalDto
{
    public function __construct(
        #[ExternalId('GitHub')]
        public readonly string $remoteId,
        public readonly string $login,
    ) {}
}
