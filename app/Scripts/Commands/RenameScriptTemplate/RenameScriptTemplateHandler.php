<?php

declare(strict_types=1);

namespace App\Scripts\Commands\RenameScriptTemplate;

use App\Bus\Contracts\CommandHandler;
use App\Scripts\Models\ScriptTemplate;

final readonly class RenameScriptTemplateHandler implements CommandHandler
{
    public function handle(RenameScriptTemplateCommand $command): void
    {
        $template = ScriptTemplate::findLockedForChange($command->template);
        $template->rename($command->name);
    }
}
