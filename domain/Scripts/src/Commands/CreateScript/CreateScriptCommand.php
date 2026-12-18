<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\CreateScript;

use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Options\Option;
use Domain\Scripts\Commands\ScriptCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Resources\ScriptResource;

/**
 * Saves a script.
 *
 * @extends ScriptCommand<ScriptResource>
 */
final readonly class CreateScriptCommand extends ScriptCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  Option<string>  $binding  the record the script belongs to, written type:id, such as profile:01J...; none
     *                                   for a script of everybody
     * @param  CreateScriptData  $data
     */
    public function __construct(
        public Option $binding,
        public CreateScriptData $data,
    ) {}
}
