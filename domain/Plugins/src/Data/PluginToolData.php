<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A tool a release adds for agents, as its page shows it: what it is called and what it does.
 */
#[TypeScript]
final class PluginToolData extends JournalData
{
    public function __construct(
        public readonly string $name,
        public readonly string $title,
        public readonly string $description,
    ) {}
}
