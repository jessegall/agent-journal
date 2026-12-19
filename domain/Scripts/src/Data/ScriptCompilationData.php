<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use Domain\Scripts\Language\Grammar\ScriptParser;
use Domain\Scripts\Language\ScriptSyntaxError;
use Domain\Scripts\Language\ScriptValidator;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the check of a script's working copy found: its problems, none when it compiles, and the flow of each of its
 * handlers when it parses.
 */
#[TypeScript]
final class ScriptCompilationData extends JournalData
{
    /**
     * @param  list<ScriptProblemData>  $problems
     * @param  list<ScriptFlowData>  $flows
     * @param  string|Optional  $scopeNotice  what the page says when a handler runs for nobody
     */
    public function __construct(
        #[DataCollectionOf(ScriptProblemData::class)]
        public readonly array $problems,
        #[DataCollectionOf(ScriptFlowData::class)]
        public readonly array $flows,
        public readonly string|Optional $scopeNotice = new Optional(),
    ) {}

    /**
     * The check of the source: every problem it has, and the flow of each handler that reads.
     */
    public static function ofSource(string $source): self
    {
        $parsed = ScriptParser::parse($source);
        $problems = array_map(self::problemOf(...), ScriptValidator::problemsOf($parsed));

        if (! $parsed->hasHandlerWithoutScope()) {
            return self::from([
                'problems' => $problems,
                'flows' => $parsed->handlers,
            ]);
        }

        return self::from([
            'problems' => $problems,
            'flows' => $parsed->handlers,
            'scopeNotice' => __('scripts.data.script_compilation.scope_notice'),
        ]);
    }

    /**
     * The problem a syntax error names.
     */
    private static function problemOf(ScriptSyntaxError $error): ScriptProblemData
    {
        return ScriptProblemData::from([
            'line' => $error->scriptLine,
            'column' => $error->column,
            'length' => $error->length,
            'message' => $error->reason,
            'fix' => $error->fix->map(ScriptFixData::from(...)),
        ]);
    }
}
