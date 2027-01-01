<?php

declare(strict_types=1);

namespace Domain\Demos\States;

use App\Engine\Records\RecordReference;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\State;
use App\Engine\States\WakeLine;
use App\Engine\Texts\QuotedLines;
use Domain\Core\Agents\AgentActorType;
use Domain\Demos\Events\DemoRunFailed;
use Domain\Demos\Models\Demo;
use Generator;

/**
 * Notifies an agent that a demo it made failed, and starts it when it does nothing.
 */
#[State(AgentActorType::class, 'demos.root', isRoot: true)]
final class DemosRootState extends ActorState
{
    /**
     * Gives the reason, and what the app printed last.
     *
     * @param  DemoRunFailed  $event
     * @return Generator<mixed, WakeLine>
     */
    #[ForActor('actorId')]
    public function onDemoRunFailed(DemoRunFailed $event): Generator
    {
        if ($event->actorId !== $this->actorId) {
            return;
        }

        $why = __("demos.prompts.{$event->failure->value}", [
            'port' => $event->port,
            'limit' => $event->detail->getOrElse(__('demos.prompts.resources')),
        ]);

        $text = __('demos.prompts.failed', [
            'name' => $event->name,
            'why' => $why,
        ]);

        foreach ($event->output as $output) {
            $text .= "\n".__('demos.prompts.output', ['output' => QuotedLines::of($output)]);
        }

        yield WakeLine::about(RecordReference::to(Demo::class, $event->demoId), $text);
    }
}
