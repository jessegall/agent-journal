<?php

declare(strict_types=1);

namespace App\Scripts\Commands\RemoveScriptTemplate;

use App\Bus\Contracts\CommandHandler;
use App\Scripts\Models\ScriptTemplate;

final readonly class RemoveScriptTemplateHandler implements CommandHandler
{
    public function handle(RemoveScriptTemplateCommand $command): void
    {
        $template = ScriptTemplate::findLockedForChange($command->template);
        $template->remove();
    }
}
