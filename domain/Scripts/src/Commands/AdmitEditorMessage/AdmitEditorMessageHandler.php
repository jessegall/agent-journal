<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\AdmitEditorMessage;

use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Results\AfterCommit;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Support\Time\Contracts\ServerClock;
use Domain\Scripts\Commands\Support\ScriptCommandHandler;
use Domain\Scripts\Jobs\StopIdleScriptEditor;
use Domain\Scripts\Models\ScriptEditor;
use Domain\Scripts\Resolvers\ScriptEditorResolver;
use Generator;

/**
 * Moves the binding's idle deadline on from now and schedules its stop at the new deadline; a save the message carries
 * is allowed at its working version. A binding the editor no longer holds is left alone.
 *
 * @deprecated
 */
final readonly class AdmitEditorMessageHandler extends ScriptCommandHandler
{
    use InteractsWithBus;

    /**
     * @param  ScriptEditorResolver<ScriptEditor>  $editor
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ScriptEditorResolver $editor,

        // ----------[ Dependencies ]----------

        private ServerClock $clock,

    ) {}

    /**
     * @return Generator<int, AfterCommit, mixed, void>
     */
    public function handle(AdmitEditorMessageCommand $command): Generator
    {
        $editor = $this->editor->byId($command->agentId)->resolve();

        if (! $editor->hasScriptEditorBinding($command->bindingId)) {
            return;
        }

        $binding = $editor->getScriptEditorBinding($command->bindingId);

        $binding->admitMessage($this->clock->now());

        if ($this->carriesSave($command)) {
            $binding->allowSave($command->saveVersion, $command->messageId);
        }

        $resource = $binding->asResource();
        $stop = StopIdleScriptEditor::forBinding($resource)->delay($resource->dueAt);

        yield $this->afterCommit($stop);
    }

    private function carriesSave(AdmitEditorMessageCommand $command): bool
    {
        return $command->saveVersion !== null && $command->messageId !== null;
    }
}
