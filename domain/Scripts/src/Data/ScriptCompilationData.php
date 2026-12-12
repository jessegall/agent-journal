<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use Domain\Scripts\Language\ParsedScript;
use Domain\Scripts\Language\ScriptParser;
use Domain\Scripts\Language\ScriptSyntaxError;
use Domain\Scripts\Language\ScriptValidator;
use Spatie\LaravelData\Attributes\DataCollectionOf;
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
     */
    public function __construct(
        #[DataCollectionOf(ScriptProblemData::class)]
        public readonly array $problems,
        #[DataCollectionOf(ScriptFlowData::class)]
        public readonly array $flows,
    ) {}

    /**
     * The check of the source: a syntax error is its one problem; a script that parses shows its flow.
     */
    public static function ofSource(string $source): self
    {
        try {
            $parsed = ScriptParser::parse($source);
        } catch (ScriptSyntaxError $error) {
            return self::from(['problems' => [self::problemOf($error)], 'flows' => []]);
        }

        return self::from(['problems' => self::problemsOf($parsed), 'flows' => $parsed->handlers]);
    }

    /**
     * The problems validating the parsed script finds; none when it is runnable.
     *
     * @return list<ScriptProblemData>
     */
    private static function problemsOf(ParsedScript $parsed): array
    {
        try {
            ScriptValidator::validate($parsed);
        } catch (ScriptSyntaxError $error) {
            return [
                self::problemOf($error),
            ];
        }

        return [];
    }

    /**
     * The problem a syntax error names.
     */
    private static function problemOf(ScriptSyntaxError $error): ScriptProblemData
    {
        return ScriptProblemData::from(['line' => $error->scriptLine, 'message' => $error->reason]);
    }
}
