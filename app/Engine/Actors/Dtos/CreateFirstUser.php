<?php

declare(strict_types=1);

namespace App\Engine\Actors\Dtos;

use App\Engine\Data\JournalDto;

/**
 * The name, email address and password of the journal's first user.
 */
final class CreateFirstUser extends JournalDto
{
    public function __construct(
        public readonly string $firstName,
        public readonly string $lastName,
        public readonly string $email,
        public readonly string $password,
    ) {}
}
