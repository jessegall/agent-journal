<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A toolkit as it is filled in now, as the server reviewed it: its key, the commands it gives, why it cannot be saved, and
 * the fingerprint a Save sends back.
 */
#[TypeScript]
final class ToolkitEditorReviewData extends JournalData
{
    /**
     * @param  string  $asked  the name and the pins it reviewed, to tell it from an older one
     * @param  string  $key
     * @param  EntryDefinitionData  $definition
     * @param  list<string>  $commands
     * @param  string  $problem  empty when it can be saved
     * @param  string  $preview
     */
    public function __construct(
        public readonly string $asked,
        public readonly string $key,
        public readonly EntryDefinitionData $definition,
        public readonly array $commands,
        public readonly string $problem,
        public readonly string $preview,
    ) {}
}
