<?php

declare(strict_types=1);

namespace Domain\Scripts\Contracts;

use Domain\Scripts\Data\CompiledScript;
use Domain\Scripts\Data\ScriptSource;

/**
 * @deprecated
 */
interface ScriptCompilation
{
    /**
     * The script source compiled into the steps a run follows.
     */
    public function compile(ScriptSource $source): CompiledScript;

    /**
     * The script source compiled and checked against the supplied access rules.
     */
    public function compileChecked(ScriptSource $source, InstructionRefusalValidator $refusals): CompiledScript;
}
