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

#[Scoped(ScriptTemplate::class, [new IdScope(new EntryValue('command.template.id'))])]
final readonly class RenameScriptTemplateHandler implements CommandHandler
{
    /**
     * @param  ScriptTemplateResolver<ScriptTemplate>  $scriptTemplate
     */
    public function __construct(
        #[Locked]
        #[ResolvesAs(ModelResolver::ONE)]
        private ScriptTemplateResolver $scriptTemplate
    ) {}

    public function handle(RenameScriptTemplateCommand $command): void
    {
        $template = $this->scriptTemplate->resolve();
        $template->rename($command->name);
    }
}
