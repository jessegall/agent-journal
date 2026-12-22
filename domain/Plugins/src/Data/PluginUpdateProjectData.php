<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One project beside an update: its name, its release, and the address of the same update for it.
 */
#[TypeScript]
final class PluginUpdateProjectData extends JournalData
{
    /**
     * @param  string  $name
     * @param  string  $line
     * @param  Option<string>  $href  none for the project the page is about
     */
    public function __construct(
        public readonly string $name,
        public readonly string $line,
        public readonly Option $href,
    ) {}
}
