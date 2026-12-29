<?php

declare(strict_types=1);

namespace App\Engine\Setups\Dto;

use App\Engine\Data\JournalDto;

/**
 * A setup an extension adds, with the class of the domain that names it.
 */
final class AddedSetup extends JournalDto
{
    public function __construct(
        public readonly Setup $setup,
        public readonly string $domain,
    ) {}
}
