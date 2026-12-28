<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use SensitiveParameter;

/**
 * One attempt to clone a repository: its container's name, the branch and its commit, which an empty
 * repository does not have, the volume it fills and the one-time
 * token its Git gets the login with from the journal.
 */
final class CloneAttempt extends JournalDto
{
    /**
     * @param  string  $containerName
     * @param  string  $repository
     * @param  string  $branch
     * @param  Option<string>  $commit
     * @param  string  $volume
     * @param  string  $cloneToken
     */
    public function __construct(
        public readonly string $containerName,
        public readonly string $repository,
        public readonly string $branch,
        public readonly Option $commit,
        public readonly string $volume,
        #[SensitiveParameter]
        public readonly string $cloneToken,
    ) {}
}
