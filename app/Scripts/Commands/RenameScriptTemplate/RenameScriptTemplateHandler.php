<?php

declare(strict_types=1);

namespace App\Scripts\Commands\RenameScriptTemplate;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Scripts\ScriptTemplateResolver;
use App\Scripts\Models\ScriptTemplate;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;

// ----------[ Resolver Scopes ]----------

#[Scoped(ScriptTemplate::class, [
    new IdScope(new EntryValue('command.template.id')),
])]

// ----------[ Class ]----------

final readonly class RenameScriptTemplateHandler implements CommandHandler
{
    /**
     * @param  ScriptTemplateResolver<ScriptTemplate>  $template
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE), Locked]
        private ScriptTemplateResolver $template,

    ) {}

    public function handle(RenameScriptTemplateCommand $command): void
    {
        $template = $this->template->resolve();
        $template->rename($command->name);
    }
}
