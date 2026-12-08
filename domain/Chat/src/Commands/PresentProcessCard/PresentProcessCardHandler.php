<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\PresentProcessCard;

use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;

/**
 * Shows the run's card as the given presentation, with what the run holds now.
 */
final readonly class PresentProcessCardHandler extends ChatCommandHandler
{
    /**
     * @param  ChatResolver<Chat>  $chat
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Scoped(ChatResolver::HOLDING_RUN_CARD, 'runId', reset: true)]
        private ChatResolver $chat,

        #[Bind, Scoped(ProcessRunResolver::ACROSS_ACTORS, ProcessRunResolver::ACROSS_PROJECTS)]
        private ProcessRunResolver $run,

    ) {}

    public function handle(PresentProcessCardCommand $command): void
    {
        $card = $this->chat->resolve()->getProcessCard($command->runId);

        $card->present($this->run->resolve(), $command->next);
    }
}
