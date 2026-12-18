<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\CompileScript;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Scripts\Commands\ScriptCommand;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Resources\ScriptResource;

/**
 * Compiles a script again with the words the journal holds now, and notifies its writer once when it stops running.
 *
 * @extends ScriptCommand<ScriptResource>
 */
final readonly class CompileScriptCommand extends ScriptCommand
{
    /**
     * @param  string  $scriptId
     * @param  Option<string>  $writerType  the key of the type of actor that wrote the script; none for a type no
     *                                      domain adds
     */
    public function __construct(
        #[Target(Script::class)]
        public string $scriptId,
        public Option $writerType = new None(),
    ) {}
}
