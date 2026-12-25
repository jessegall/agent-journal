<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;
use SensitiveParameter;

/**
 * The user name and the password Git signs in with at a server.
 */
final class GitLogin extends JournalDto
{
    public function __construct(
        public readonly string $username,
        #[SensitiveParameter]
        public readonly string $password,
    ) {}
}
