<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use Domain\Scripts\Language\Lexing\SourcePosition;
use Domain\Scripts\Language\ScriptEvaluation;
use Domain\Scripts\Language\ScriptValidator;
use Override;

/**
 * An operand that reads a field, such as hook.prompt.text.
 */
final readonly class FieldNode extends OperandNode
{
    /**
     * @param  non-empty-list<string>  $path
     */
    public function __construct(public array $path, public SourcePosition $position) {}

    #[Override]
    public function valueIn(ScriptEvaluation $evaluation): mixed
    {
        return $evaluation->valueAt($this->path);
    }

    #[Override]
    public function validate(ScriptValidator $validator): void
    {
        $validator->field($this->path, $this->position);
    }
}
