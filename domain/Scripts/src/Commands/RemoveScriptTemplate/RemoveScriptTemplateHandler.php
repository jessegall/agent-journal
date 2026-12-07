<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\RemoveScriptTemplate;

use App\Bus\Contracts\CommandHandler;
use Domain\Scripts\Resolvers\ScriptTemplateResolver;
use Domain\Scripts\Models\ScriptTemplate;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;

final readonly class RemoveScriptTemplateHandler implements CommandHandler
{
    /**
     * @param  ScriptTemplateResolver<ScriptTemplate>  $template
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('template.id'), Lock]
        private ScriptTemplateResolver $template,

    ) {}

    public function handle(RemoveScriptTemplateCommand $command): void
    {
        $template = $this->template->resolve();

        $template->remove();
    }
}
