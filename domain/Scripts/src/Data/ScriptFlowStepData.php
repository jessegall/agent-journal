<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use Domain\Scripts\Language\Grammar\Nodes\IfNode;
use Domain\Scripts\Language\Grammar\Nodes\StatementNode;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One step of a script's flow: its keyword, its text and its line, with the steps of each branch of an IF.
 */
#[TypeScript]
final class ScriptFlowStepData extends JournalData
{
    /**
     * @param  list<ScriptFlowStepData>  $yes
     * @param  list<ScriptFlowStepData>  $no
     */
    public function __construct(
        public readonly string $keyword,
        public readonly string $text,
        public readonly int $line,
        #[DataCollectionOf(ScriptFlowStepData::class)]
        public readonly array $yes = [],
        #[DataCollectionOf(ScriptFlowStepData::class)]
        public readonly array $no = [],
    ) {}

    /**
     * The step of one statement, with its branches when it is an IF.
     */
    public static function fromStatement(StatementNode $statement): self
    {
        $step = [
            'keyword' => $statement->keyword(),
            'text' => $statement->summary(),
            'line' => $statement->position->line,
        ];

        if ($statement instanceof IfNode) {
            $step['yes'] = $statement->then;
            $step['no'] = $statement->otherwise;
        }

        return self::from($step);
    }
}
