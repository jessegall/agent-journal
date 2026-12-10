<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\PresentProcessCard;

use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;

/**
 * Shows the run's card as the given presentation, with what the run holds now.
 *
 * @deprecated
 */
final readonly class PresentProcessCardHandler extends ChatCommandHandler
{
    /**
     * @param  ChatResolver<Chat>  $chat
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ChatResolver $chat,

        private ProcessRunResolver $run,

    ) {}

    public function handle(PresentProcessCardCommand $command): void
    {
        $card = $this->chat->holdingRunCard($command->runId)->resolve()->getProcessCard($command->runId);

        $card->present($this->run->acrossActors()->acrossProjects()->byId($command->runId)->resolve(), $command->next);
    }
}
