<?php

declare(strict_types=1);

namespace App\Engine\Setups\Dto;

use App\Engine\Data\JournalDto;

/**
 * The setup an actor goes through.
 */
final class CreateSetupRunData extends JournalDto
{
    public function __construct(
        public readonly string $setup,
    ) {}
}
