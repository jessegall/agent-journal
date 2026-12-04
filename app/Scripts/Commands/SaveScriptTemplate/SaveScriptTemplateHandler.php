<?php

declare(strict_types=1);

namespace App\Scripts\Commands\SaveScriptTemplate;

use App\Bus\Contracts\CommandHandler;
use App\Scripts\Models\ScriptTemplate;
use App\Support\Data\RecordIdentity;

final readonly class SaveScriptTemplateHandler implements CommandHandler
{
    public function handle(SaveScriptTemplateCommand $command): RecordIdentity
    {
        $template = ScriptTemplate::create(
            $command->dispatchedBy(),
            $command->name,
            $command->description,
            $command->source,
        );

        return RecordIdentity::of($template);
    }
}
