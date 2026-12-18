<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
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
}
