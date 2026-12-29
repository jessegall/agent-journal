<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Bus\Command;
use App\Engine\Data\JournalDto;

/**
 * The commands by which a user handles the shipped parts of one kind of record.
 */
final class ShippedCommands extends JournalDto
{
    /**
     * @param  class-string<Command>  $reset
     * @param  class-string<Command>  $keep
     * @param  class-string<Command>  $takeBack
     */
    public function __construct(
        public readonly string $reset,
        public readonly string $keep,
        public readonly string $takeBack,
    ) {}
}
