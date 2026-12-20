<?php

declare(strict_types=1);

namespace App\Http\Dto;

use App\Engine\Bus\Command;
use App\Engine\Data\JournalDto;

/**
 * The commands of a written text its page runs.
 */
final class EditorCommandSet extends JournalDto
{
    /**
     * @param  class-string<Command>  $update
     * @param  class-string<Command>  $publish
     * @param  class-string<Command>  $restore
     */
    public function __construct(
        public readonly string $update,
        public readonly string $publish,
        public readonly string $restore,
    ) {}
}
