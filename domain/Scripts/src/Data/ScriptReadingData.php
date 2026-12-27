<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use Domain\Scripts\Models\Script;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A script as an agent reads it: its source and the problems the check finds in it.
 */
final class ScriptReadingData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $name
     * @param  string  $source
     * @param  list<ScriptProblemData>  $problems
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly string $source,
        #[DataCollectionOf(ScriptProblemData::class)]
        public readonly array $problems,
    ) {}

    /**
     * The script with what the check finds in it now.
     */
    public static function fromScript(Script $script): self
    {
        $compilation = ScriptCompilationData::ofSource($script->source);

        return new self($script->id, $script->name, $script->source, $compilation->problems);
    }
}
