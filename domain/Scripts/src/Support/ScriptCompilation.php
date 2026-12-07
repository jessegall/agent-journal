<?php

declare(strict_types=1);

namespace Domain\Scripts\Support;

use Domain\Scripts\Enums\DiagnosticCode;
use Domain\Scripts\Contracts\InstructionRefusalCheck;
use Domain\Scripts\Contracts\ScriptChecker as ScriptCheckerContract;
use Domain\Scripts\Contracts\ScriptCompilation as ScriptCompilationContract;
use Domain\Scripts\Data\CompiledScript;
use Domain\Scripts\Data\ScriptSource;
use Domain\Scripts\Exceptions\InvalidScript;
use Domain\Scripts\Exceptions\ScriptSyntaxError;

final readonly class ScriptCompilation implements ScriptCompilationContract
{
    public function __construct(private ScriptCheckerContract $checks) {}

    public function compile(ScriptSource $source): CompiledScript
    {
        $check = $this->checks->check($source);

        if ($check->compiled === null) {
            throw InvalidScript::withDiagnostics($check->diagnostics);
        }

        return $check->compiled;
    }

    public function compileChecked(ScriptSource $source, InstructionRefusalCheck $refusals): CompiledScript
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
