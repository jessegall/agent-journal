<?php

declare(strict_types=1);

namespace App\Scripts;

use Domain\Scripts\Enums\DiagnosticCode;
use App\Scripts\Contracts\InstructionRefusalCheck;
use App\Scripts\Contracts\ScriptChecker as ScriptCheckerContract;
use App\Scripts\Contracts\ScriptCompilation as ScriptCompilationContract;
use App\Scripts\Data\CompiledScript;
use App\Scripts\Data\ScriptSource;
use App\Scripts\Exceptions\InvalidScript;
use App\Scripts\Exceptions\ScriptSyntaxError;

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
