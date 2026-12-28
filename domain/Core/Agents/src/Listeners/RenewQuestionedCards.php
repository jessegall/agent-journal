<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Shell\Events\ShellClassificationCreated;
use App\Engine\States\Commands\RenewToolCard\RenewToolCardCommand;
use App\Engine\States\Contracts\KnownFrameReader;
use Domain\Core\Agents\States\ClassifyCommandsState;

/**
 * Writes the tool rules of the agents that were asked to classify a command anew, once any agent classified one.
 */
final readonly class RenewQuestionedCards
{
    public function __construct(private KnownFrameReader $frames, private CommandBus $commands) {}

    /**
     * Renews the rules of each agent with such a question, as the answer may end it for that agent too.
     */
    public function handle(ShellClassificationCreated $event): void
    {
        foreach ($this->frames->allHoldersOf(ClassifyCommandsState::class) as $actorId) {
            $this->commands->dispatch(new RenewToolCardCommand($actorId));
        }
    }
}
