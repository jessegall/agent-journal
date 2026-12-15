<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Data;

use App\Engine\Data\JournalData;

/**
 * A key of a terminal screen and what it does, such as Enter start.
 */
final class MenuKeyData extends JournalData
{
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $action,
    ) {}
}
