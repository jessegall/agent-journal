<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\UpdateScript;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Options\Option;
use Domain\Scripts\Commands\ScriptCommand;
use Domain\Scripts\Data\UpdateScriptData;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Resources\ScriptResource;

/**
 * Changes a script.
 *
 * @extends ScriptCommand<ScriptResource>
 */
#[PageCommand]
#[Policy(Script::class, Authorize::Update)]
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
