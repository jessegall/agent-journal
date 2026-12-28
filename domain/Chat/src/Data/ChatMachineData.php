<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A machine of the user a new chat can work on, as the menu shows it.
 */
#[TypeScript]
final class ChatMachineData extends JournalData
{
    /**
     * @param  string  $name
     * @param  list<string>  $drivers  the keys of the providers whose program it has
     * @param  Option<string>  $reason  why it takes no chat now, in short; none for one that does
     */
    public function __construct(
        public readonly string $name,
        public readonly array $drivers,
        public readonly Option $reason,
    ) {}
}
