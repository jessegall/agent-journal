<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\SaveScriptTemplate;

use App\Bus\Contracts\CommandHandler;
use App\Support\Data\RecordIdentity;
use Domain\Scripts\Models\ScriptTemplate;

final readonly class SaveScriptTemplateHandler implements CommandHandler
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
