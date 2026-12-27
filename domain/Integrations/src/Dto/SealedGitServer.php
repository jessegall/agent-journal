<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;

/**
 * A sign-in at a Git server, with the reference of its sealed key.
 */
final class SealedGitServer extends JournalDto
{
    public function __construct(
        public readonly string $provider,
        public readonly string $server,
        public readonly string $username,
        public readonly string $reference,
        public readonly KeyDetails $details = new KeyDetails(),
    ) {}
}
