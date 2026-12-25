<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use Domain\Plugins\Dto\PluginToolDescription;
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

    /**
     * The tool as the release describes it.
     */
    public static function fromPluginToolDescription(PluginToolDescription $tool): self
    {
        return self::from([
            'name' => $tool->name,
            'title' => $tool->title,
            'description' => $tool->description,
        ]);
    }
}
