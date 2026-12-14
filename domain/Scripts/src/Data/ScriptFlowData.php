<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use Domain\Scripts\Language\Grammar\Nodes\HandlerNode;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The flow of one handler of a script, drawn from the compiled script: its trigger and lines, and its steps in order.
 */
#[TypeScript]
final class ScriptFlowData extends JournalData
{
    /**
     * @param  string  $trigger
     * @param  int  $line
     * @param  int  $endLine
     * @param  list<ScriptFlowStepData>  $steps
     */
    public function __construct(
        public readonly string $trigger,
        public readonly int $line,
        public readonly int $endLine,
        #[DataCollectionOf(ScriptFlowStepData::class)]
        public readonly array $steps,
    ) {}

    /**
     * The flow of the handler.
     */
    public static function fromHandler(HandlerNode $handler): self
    {
        return self::from([
            'trigger' => $handler->triggerName,
            'line' => $handler->position->line,
            'endLine' => $handler->endLine,
            'steps' => $handler->statements,
        ]);
    }
}
