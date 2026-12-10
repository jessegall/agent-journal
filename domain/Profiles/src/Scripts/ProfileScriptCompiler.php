<?php

declare(strict_types=1);

namespace Domain\Profiles\Scripts;

use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use Domain\Profiles\Dtos\ProfileDefinition;
use Domain\Scripts\Contracts\ScriptCompilation;
use Domain\Scripts\Data\CompiledScript;
use Domain\Scripts\Data\ScriptSource;
use Domain\Scripts\Support\ScriptKeywordRegistry;

/** Compiles a profile's script under the permissions of the revision it will run in. 
 * @deprecated
 */
final readonly class ProfileScriptCompiler
{
    public function __construct(
        private ScriptCompilation $scripts,
        private ScriptKeywordRegistry $keywords,
        private AgentTextRenderer $texts,
    ) {}

    public function compile(ScriptSource $source, ProfileDefinition $profile): CompiledScript
    {
        $refusals = new ProfileInstructionValidator(
            $profile,
            $this->keywords,
            $this->texts,
        );

        return $this->scripts->compileChecked($source, $refusals);
    }
}
