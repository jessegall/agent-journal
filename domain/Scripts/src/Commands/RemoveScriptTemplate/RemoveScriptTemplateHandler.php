<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\RemoveScriptTemplate;

use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Domain\Scripts\Commands\Support\ScriptCommandHandler;
use Domain\Scripts\Models\ScriptTemplate;
use Domain\Scripts\Resolvers\ScriptTemplateResolver;

final readonly class RemoveScriptTemplateHandler extends ScriptCommandHandler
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
