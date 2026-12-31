<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Data;

use App\Engine\Attributes\KeyedByName;
use App\Engine\Data\JournalData;

/**
 * What the scripts carry out: the name of an action with its values.
 */
final class MenuSelectionData extends JournalData
{
    /**
     * @param  string  $type
     * @param  array<string, string>  $values
     */
    public function __construct(
        public readonly string $type,
        #[KeyedByName('the name of the value of the action')]
        public readonly array $values,
    ) {}
}
