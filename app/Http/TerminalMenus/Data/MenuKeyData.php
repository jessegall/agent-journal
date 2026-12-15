<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Data;

use App\Engine\Data\JournalData;

/**
 * A key of a terminal screen and what it does, such as Enter start.
 */
final class MenuKeyData extends JournalData
{
    /**
     * @param  string  $key
     * @param  list<string>  $input
     * @param  string  $label
     * @param  array{type: string, values: array<string, mixed>}  $onSelect
     */
    public function __construct(
        public readonly string $key,
        public readonly array $input,
        public readonly string $label,
        public readonly array $onSelect,
    ) {}
}
