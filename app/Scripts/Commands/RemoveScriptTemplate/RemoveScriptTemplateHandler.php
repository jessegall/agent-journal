<?php

declare(strict_types=1);

namespace App\Scripts\Commands\RemoveScriptTemplate;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Scripts\ScriptTemplateResolver;
use App\Support\Resolver\Attributes\Locked;

final readonly class RemoveScriptTemplateHandler implements CommandHandler
{
    public function __construct(#[Locked]
        private ScriptTemplateResolver $scriptTemplateResolver) {}

    public function handle(RemoveScriptTemplateCommand $command): void
    {
        $template = $this->scriptTemplateResolver->oneById($command->template->id)->resolve();
        $template->remove();
    }
}
