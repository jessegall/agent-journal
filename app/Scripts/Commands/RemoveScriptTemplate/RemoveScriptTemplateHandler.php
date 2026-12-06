<?php

declare(strict_types=1);

namespace App\Scripts\Commands\RemoveScriptTemplate;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Scripts\ScriptTemplateResolver;
use App\Support\Resolver\Attributes\Resolver;

final readonly class RemoveScriptTemplateHandler implements CommandHandler
{
    public function __construct(#[Resolver]
        private ScriptTemplateResolver $scriptTemplateResolver) {}

    public function handle(RemoveScriptTemplateCommand $command): void
    {
        $template = $this->scriptTemplateResolver->lockedForChange($command->template)->resolve();
        $template->remove();
    }
}
