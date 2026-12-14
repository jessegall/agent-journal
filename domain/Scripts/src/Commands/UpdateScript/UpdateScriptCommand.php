<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\UpdateScript;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Scripts\Commands\ScriptCommand;
use Domain\Scripts\Data\UpdateScriptData;
use Domain\Scripts\Models\Script;
use PhpOption\Option;

/**
 * Changes a script.
 */
final readonly class UpdateScriptCommand extends ScriptCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $scriptId
     * @param  Option<string>  $baseSource  the saved text the writer started from; none when nobody wrote it by hand
     * @param  UpdateScriptData  $data
     */
    public function __construct(
        #[Target(Script::class)]
        public string $scriptId,
        public Option $baseSource,
        public UpdateScriptData $data,
    ) {}
}
