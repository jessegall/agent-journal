<?php

declare(strict_types=1);

namespace App\Scripts\Contracts;

use App\Profiles\Dtos\ProfileDefinition;
use App\Scripts\Data\CompiledScript;
use App\Scripts\Data\ScriptSource;

interface ScriptCompilation
{
    /**
     * The script source compiled into the steps a run follows.
     */
    public function compile(ScriptSource $source): CompiledScript;

    /**
     * The script source compiled for the profile, so its commands are checked against what the profile may run.
     */
    public function compileForProfile(ScriptSource $source, ProfileDefinition $profile): CompiledScript;
}
