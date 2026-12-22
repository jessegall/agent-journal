<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One line of a list about a plugin that opens a page: its name, the words under it and the address.
 */
#[TypeScript]
final class PluginLineData extends JournalData
{
    public function __construct(
        public readonly string $name,
        public readonly string $line,
        public readonly string $href,
    ) {}
}
