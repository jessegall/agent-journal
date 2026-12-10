<?php

declare(strict_types=1);

namespace Domain\Scripts\Support;

use Domain\Scripts\Contracts\InstructionRefusalValidator;
use Domain\Scripts\Contracts\ScriptCompilation as ScriptCompilationContract;
use Domain\Scripts\Contracts\ScriptValidator as ScriptValidatorContract;
use Domain\Scripts\Data\CompiledScript;
use Domain\Scripts\Data\ScriptSource;
use Domain\Scripts\Enums\DiagnosticCode;
use Domain\Scripts\Exceptions\InvalidScript;
use Domain\Scripts\Exceptions\ScriptSyntaxError;

/**
 * @deprecated
 */
final readonly class ScriptCompilation implements ScriptCompilationContract
{
    public function __construct(private ScriptValidatorContract $validations) {}

    public function compile(ScriptSource $source): CompiledScript
    {
        $validation = $this->validations->validate($source);

        if ($validation->compiled === null) {
            throw InvalidScript::withDiagnostics($validation->diagnostics);
        }

        return $validation->compiled;
    }

    public function compileChecked(ScriptSource $source, InstructionRefusalValidator $refusals): CompiledScript
    {
        $compiled = $this->compile($source);

        foreach ($compiled->instructions as $instruction) {
            $refusal = $instruction->operand->refusalFor($refusals, $instruction->keyword);

            if ($refusal !== null) {
                $failure = ScriptSyntaxError::at(DiagnosticCode::CommandNotAllowed, $instruction->source, $refusal);

                throw InvalidScript::withDiagnostics([$failure->diagnostic]);
            }
        }

        return $compiled;
    }
}
