<?php

declare(strict_types=1);

namespace App\Scripts\Commands\RenameScriptTemplate;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Scripts\ScriptTemplateResolver;
use App\Support\Resolver\Attributes\Resolver;

final readonly class RenameScriptTemplateHandler implements CommandHandler
{
    public function __construct(#[Resolver(lock: true)]
        private ScriptTemplateResolver $scriptTemplateResolver) {}

    public function handle(RenameScriptTemplateCommand $command): void
    {
        $template = $this->scriptTemplateResolver->oneById($command->template->id)->resolve();
        $template->rename($command->name);
    }
}
