<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use Domain\Toolkits\Models\ToolkitEntry;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An install step a new tool can come from: its key, its name, the programs it puts on an image and where it came from,
 * the journal or an imported archive.
 */
#[TypeScript]
final class InstallStepChoiceData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $name
     * @param  list<string>  $programs
     * @param  string  $source  such as Journal or Imported
     */
    public function __construct(
        public readonly string $key,
        public readonly string $name,
        public readonly array $programs,
        public readonly string $source,
    ) {}

    /**
     * The install step as a choice, with the programs it puts on an image and where it came from.
     */
    public static function fromToolkitEntry(ToolkitEntry $step): self
    {
        $frozen = $step->frozen();
        $programs = array_keys($frozen->stepExports());
        $sourceKey = $frozen->isFromArchive()
            ? 'toolkits.tool_editor.from_archive'
            : 'toolkits.tool_editor.from_journal';
        $source = __($sourceKey);

        return new self($step->key, $step->name, $programs, $source);
    }
}
