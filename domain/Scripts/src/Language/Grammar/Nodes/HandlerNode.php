<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use App\Engine\Scripting\ScriptNode;
use Domain\Scripts\Language\Lexing\SourcePosition;
use Domain\Scripts\Language\ScriptValidator;

/**
 * ON a trigger, and the statements it runs: the trigger is the name of a hook's moment or the class of an event.
 */
final readonly class HandlerNode implements Node
{
    /**
     * @param  list<ScriptNode>  $statements
     */
    public function __construct(
        public string $trigger,
        public bool $isEvent,
        public array $statements,
        public SourcePosition $position,
        public int $endLine,
    ) {}

    /**
     * Hands the validator what the handler and its statements name.
     */
    public function validate(ScriptValidator $validator): void
    {
        if ($this->isEvent) {
            $validator->event($this->trigger, $this->position);
        }

        foreach ($this->statements as $statement) {
            $statement->validate($validator);
        }
    }
}
