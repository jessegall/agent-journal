<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use Domain\Scripts\Language\ScriptLanguageGuide;
use Domain\Scripts\Models\Script;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A script as an agent reads it: the source that runs, the working copy with the problems the check finds in it, and the
 * language in one page.
 */
final class ScriptReadingData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $name
     * @param  string  $source
     * @param  string  $workingCopy
     * @param  list<ScriptProblemData>  $problems
     * @param  string  $language
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly string $source,
        public readonly string $workingCopy,
        #[DataCollectionOf(ScriptProblemData::class)]
        public readonly array $problems,
        public readonly string $language,
    ) {}

    /**
     * The script with the check of its working copy as it is now.
     */
    public static function fromScript(Script $script): self
    {
        $workingCopy = $script->workingCopy();
        $compilation = ScriptCompilationData::ofSource($workingCopy);
        $language = ScriptLanguageGuide::text();

        return new self(
            $script->id,
            $script->name,
            $script->source,
            $workingCopy,
            $compilation->problems,
            $language,
        );
    }
}
