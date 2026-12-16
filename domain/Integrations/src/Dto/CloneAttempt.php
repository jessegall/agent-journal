<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;
use SensitiveParameter;

/**
 * One attempt to clone a repository: its container's name, the commit and branch, the volume it fills and the one-time
 * token its Git gets the login with from the journal.
 */
final class CloneAttempt extends JournalDto
{
    public function __construct(
        public readonly string $containerName,
        public readonly string $repository,
        public readonly string $branch,
        public readonly string $commit,
        public readonly string $volume,
        #[SensitiveParameter]
        public readonly string $cloneToken,
    ) {}
}
