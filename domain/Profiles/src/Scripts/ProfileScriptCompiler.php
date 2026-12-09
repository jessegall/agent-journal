<?php

declare(strict_types=1);

namespace Domain\Profiles\Scripts;

use App\Access\Contracts\ReadEntitlementRegistry;
use App\Actors\Contracts\AgentTextRenderer;
use Domain\Profiles\Dtos\ProfileDefinition;
use Domain\Scripts\Contracts\ScriptCompilation;
use Domain\Scripts\Data\CompiledScript;
use Domain\Scripts\Data\ScriptSource;
use Domain\Scripts\Support\ScriptKeywordRegistry;
use Domain\Scripts\Support\ScriptObjectRegistry;

/** Compiles a profile's script under the permissions of the revision it will run in. */
final readonly class ProfileScriptCompiler
{
    public function __construct(
        private ScriptCompilation $scripts,
        private ScriptKeywordRegistry $keywords,
        private ScriptObjectRegistry $objects,
        private ReadEntitlementRegistry $reads,
        private AgentTextRenderer $texts,
    ) {}

    public function compile(ScriptSource $source, ProfileDefinition $profile): CompiledScript
    {
        $refusals = new ProfileInstructionValidator(
            $profile,
            $this->keywords,
            $this->objects,
            $this->reads,
            $this->texts,
        );

        return $this->scripts->compileChecked($source, $refusals);
    }
}
