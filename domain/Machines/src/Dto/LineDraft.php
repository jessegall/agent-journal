<?php

declare(strict_types=1);

namespace Domain\Machines\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;

/**
 * What a new line is made of: its number, its script, the program it names and the address it leads to.
 */
final class LineDraft extends JournalDto
{
    /**
     * @param  string  $id
     * @param  string  $script
     * @param  string  $programVersion
     * @param  string  $address
     * @param  Option<string>  $pin
     */
    public function __construct(
        public readonly string $id,
        public readonly string $script,
        public readonly string $programVersion,
        public readonly string $address,
        public readonly Option $pin,
    ) {}
}
