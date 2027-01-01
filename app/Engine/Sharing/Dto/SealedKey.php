<?php

declare(strict_types=1);

namespace App\Engine\Sharing\Dto;

use App\Engine\Data\JournalDto;

/**
 * A key sealed again for the next generation of a link, before the transaction that uses it.
 */
final class SealedKey extends JournalDto
{
    /**
     * @param  string  $reference  where it is sealed now
     * @param  string  $from  where the key it was opened from is sealed
     */
    public function __construct(
        public readonly string $reference,
        public readonly string $from,
    ) {}
}
