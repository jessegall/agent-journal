<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use App\Engine\Scripting\Contracts\ScriptRun;
use App\Engine\Scripting\Contracts\ScriptValidation;
use Domain\Scripts\Language\Lexing\SourcePosition;
use Override;
use PhpOption\Option;

/**
 * An operand that reads a field, such as hook.prompt.
 */
final readonly class FieldNode extends OperandNode
{
    /**
     * @param  non-empty-list<string>  $path
     * @param  SourcePosition  $position
     */
    public function __construct(public array $path, public SourcePosition $position) {}

    #[Override]
    public function valueIn(ScriptRun $run): mixed
    {
        return $run->valueAt($this->path);
    }

    #[Override]
    public function typeIn(ScriptValidation $validation): Option
    {
        return $validation->valueType($this->path);
    }

    #[Override]
    public function validate(ScriptValidation $validation): void
    {
        $validation->field($this->path, $this->position->line);
    }
}
