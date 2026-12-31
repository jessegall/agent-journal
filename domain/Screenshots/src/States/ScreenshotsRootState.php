<?php

declare(strict_types=1);

namespace Domain\Screenshots\States;

use App\Engine\Records\RecordReference;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\State;
use App\Engine\States\WakeLine;
use Domain\Core\Agents\AgentActorType;
use Domain\Screenshots\Events\BrowserInstalled;
use Domain\Screenshots\Models\BrowserInstall;
use Generator;

/**
 * Has an agent that asked for the browser take its pictures once it is there.
 */
#[State(AgentActorType::class, 'screenshots.root', isRoot: true)]
final class ScreenshotsRootState extends ActorState
{
    /**
     * Starts the agent that asked, as its turn ended without the pictures.
     *
     * @param  BrowserInstalled  $event
     * @return Generator<int, WakeLine>
     */
    #[ForActor('actorId')]
    public function onBrowserInstalled(BrowserInstalled $event): Generator
    {
        if ($event->actorId === $this->actorId) {
            $install = RecordReference::to(BrowserInstall::class, $event->installId);

            yield WakeLine::about($install, __('screenshots.prompts.browser_installed'));
        }
    }
}
