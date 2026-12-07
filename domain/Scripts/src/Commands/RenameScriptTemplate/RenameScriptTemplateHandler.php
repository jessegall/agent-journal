<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\RenameScriptTemplate;

use App\Bus\Contracts\CommandHandler;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Domain\Scripts\Models\ScriptTemplate;
use Domain\Scripts\Resolvers\ScriptTemplateResolver;

final readonly class RenameScriptTemplateHandler implements CommandHandler
{
    /**
     * @param  ScriptTemplateResolver<ScriptTemplate>  $template
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('template.id'), Lock]
        private ScriptTemplateResolver $template,

    ) {}

    public function handle(RenameScriptTemplateCommand $command): void
    {
        $template = $this->template->resolve();

        $template->rename($command->name);
    }
}
