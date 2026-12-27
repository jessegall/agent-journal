<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;
use SensitiveParameter;

/**
 * One push of a project's volume to its new repository, with the one-time token its container requests the login with.
 */
final class PushAttempt extends JournalDto
{
    public function __construct(
        public readonly string $containerName,
        public readonly string $host,
        public readonly string $repository,
        public readonly string $volume,
        #[SensitiveParameter]
        public readonly string $loginToken,
    ) {}
}
