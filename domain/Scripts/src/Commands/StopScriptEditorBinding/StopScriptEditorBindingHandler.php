<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\StopScriptEditorBinding;

use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Carbon\CarbonImmutable;
use Domain\Scripts\Commands\Support\ScriptCommandHandler;
use Domain\Scripts\Models\ScriptEditor;
use Domain\Scripts\Resolvers\ScriptEditorResolver;

/**
 * Makes the one change of the script editor binding its command names.
 */
final readonly class StopScriptEditorBindingHandler extends ScriptCommandHandler
{
    /**
     * @param  ScriptEditorResolver<ScriptEditor>  $editor
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('agentId'), Lock]
        private ScriptEditorResolver $editor,

    ) {}

    public function handle(StopScriptEditorBindingCommand $command): void
    {
        $editor = $this->editor->resolve();

        $bindingId = $command->bindingId;

        if (! $editor->hasScriptEditorBinding($bindingId)) {
            return;
        }

        $editor->getScriptEditorBinding($bindingId)->stop(CarbonImmutable::now());
    }
}
