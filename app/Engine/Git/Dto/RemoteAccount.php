<?php

declare(strict_types=1);

namespace App\Engine\Git\Dto;

use App\Engine\Data\JournalDto;

/**
 * An account of a user that Git may sign in with for a remote.
 */
final class RemoteAccount extends JournalDto
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $login,
    ) {}
}
