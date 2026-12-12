<?php

declare(strict_types=1);

namespace App\Engine\Docker\Dtos;

use App\Engine\Data\JournalDto;
use App\Engine\Records\Attributes\ExternalId;

/**
 * A container Docker runs, by the id Docker gave it and the name it runs under.
 */
final class Container extends JournalDto
{
    public function __construct(
        #[ExternalId('Docker')]
        public readonly string $id,
        public readonly string $name,
    ) {}
}
