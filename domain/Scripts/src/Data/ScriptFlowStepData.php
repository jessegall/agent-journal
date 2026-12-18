<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Engine\Scripting\ScriptNode;
use Domain\Scripts\Nodes\IfNode;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One step of a script's flow: its keyword, its text and its line, with the steps of each branch of an IF.
 */
#[TypeScript]
final class ScriptFlowStepData extends JournalData
{
    /**
     * @param  string  $keyword
     * @param  Option<string>  $text  what follows the keyword; none when the statement shows only its keyword
     * @param  int  $line
     * @param  list<ScriptFlowStepData>  $yes
     * @param  list<ScriptFlowStepData>  $no
     */
    public function __construct(
        public readonly string $keyword,
        public readonly Option $text,
        public readonly int $line,
        #[DataCollectionOf(ScriptFlowStepData::class)]
        public readonly array $yes = [],
        #[DataCollectionOf(ScriptFlowStepData::class)]
        public readonly array $no = [],
    ) {}

    /**
     * The step of one statement, with its branches when it is an IF.
     */
    public static function fromStatement(ScriptNode $statement): self
    {
        $step = [
            'keyword' => $statement->keyword(),
            'text' => $statement->summary(),
            'line' => $statement->line,
        ];

        if ($statement instanceof IfNode) {
            $step['yes'] = $statement->children;
            $step['no'] = $statement->otherwise;
        }

        return self::from($step);
    }
}
