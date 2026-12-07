<?php

declare(strict_types=1);

namespace App\Scripts\Contracts;

use App\Scripts\Data\CompiledScript;
use App\Scripts\Data\ScriptSource;

interface ScriptCompilation
{
    /**
     * The script source compiled into the steps a run follows.
     */
    public function compile(ScriptSource $source): CompiledScript;

    /**
     * The script source compiled and checked against the supplied access rules.
     */
    public function compileChecked(ScriptSource $source, InstructionRefusalCheck $refusals): CompiledScript;
}
