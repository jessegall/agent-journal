<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One value a script keeps, as the Store panel shows it: its name, whose it is, the value and when it changed.
 */
#[TypeScript]
final class ScriptStoreItemData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $name
     * @param  string  $whose  the actor's name, or every script for a shared value
     * @param  string  $value
     * @param  string  $changed
     * @param  string|Optional  $sharedNote  the scripts that use a shared value; left out for a value of this script
     * @param  string|Optional  $clearHref  the address that clears a shared value; left out for a value of this script
     */
    public function __construct(
        public readonly string $key,
        public readonly string $name,
        public readonly string $whose,
        public readonly string $value,
        public readonly string $changed,
        public readonly string|Optional $sharedNote = new Optional(),
        public readonly string|Optional $clearHref = new Optional(),
    ) {}
}
