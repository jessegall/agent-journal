<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\SaveScriptTemplate;

use App\Deprecated\Support\Data\RecordIdentity;
use Domain\Scripts\Commands\Support\ScriptCommandHandler;
use Domain\Scripts\Models\ScriptTemplate;

/**
 * @deprecated
 */
final readonly class SaveScriptTemplateHandler extends ScriptCommandHandler
{
    public function handle(SaveScriptTemplateCommand $command): RecordIdentity
    {
        $template = ScriptTemplate::create(
            $command->actor(),
            $command->name,
            $command->description,
            $command->source,
        );

        return RecordIdentity::of($template);
    }
}
