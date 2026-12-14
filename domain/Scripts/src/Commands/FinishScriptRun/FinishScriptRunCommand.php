<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\FinishScriptRun;

use App\Engine\Bus\Attributes\Target;
use Domain\Scripts\Commands\ScriptCommand;
use Domain\Scripts\Models\Script;

final readonly class FinishScriptRunCommand extends ScriptCommand
{
    public function __construct(
        #[Target(Script::class)]
        public string $scriptId,
        public string $runId,
    ) {}
}
