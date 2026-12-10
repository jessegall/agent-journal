<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\StopIdleScriptEditor;

use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Support\Time\Contracts\ServerClock;
use Carbon\CarbonImmutable;
use Domain\Scripts\Commands\StopScriptEditorBinding\StopScriptEditorBindingCommand;
use Domain\Scripts\Commands\Support\ScriptCommandHandler;
use Domain\Scripts\Models\ScriptEditor;
use Domain\Scripts\Models\ScriptEditorBinding;
use Domain\Scripts\Resolvers\ScriptEditorResolver;
use Generator;

/**
 * @deprecated
 */
#[Atomic]

final readonly class StopIdleScriptEditorHandler extends ScriptCommandHandler
{
    /**
     * @param  ScriptEditorResolver<ScriptEditor>  $editor
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('currentScriptEditorBinding')]
        private ScriptEditorResolver $editor,

        // ----------[ Dependencies ]----------

        private ServerClock $clock,

    ) {}

    /**
     * @return Generator<int, StopAgentCommand|StopScriptEditorBindingCommand, null, void>
     */
    public function handle(StopIdleScriptEditorCommand $command): Generator
    {
        $editor = $this->editor->byId($command->agentId)->resolve();

        $now = $this->clock->now();
        $binding = $editor->currentScriptEditorBinding;
        $editorId = $editor->id;

        if ($this->hasNoDueEditorBinding($binding, $command, $now)) {
            return;
        }

        if ($editor->hasRunningAgentSessions()) {
            yield new StopAgentCommand($editorId);
        }

        yield new StopScriptEditorBindingCommand($editorId, $binding->id);
    }

    /** @phpstan-assert-if-false =\Domain\Scripts\Models\ScriptEditorBinding $binding */
    private function hasNoDueEditorBinding(
        JournalModel|null $binding,
        StopIdleScriptEditorCommand $command,
        CarbonImmutable $now,
    ): bool {
        return ! $binding instanceof ScriptEditorBinding
            || $binding->id !== $command->bindingId
            || ! $binding->isDue($command->generation, $now);
    }
}
