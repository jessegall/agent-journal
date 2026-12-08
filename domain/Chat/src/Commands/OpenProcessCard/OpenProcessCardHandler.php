<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\OpenProcessCard;

use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Models\Chat;
use Domain\Chat\Models\ProcessCard;
use Domain\Chat\Resolvers\ChatResolver;

/**
 * Makes the run's card in the chat its fact names.
 */
final readonly class OpenProcessCardHandler extends ChatCommandHandler
{
    /**
     * @param  ChatResolver<Chat>  $chat
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('address.inbox.id'), Lock, Scoped(reset: true)]
        private ChatResolver $chat,

    ) {}

    public function handle(OpenProcessCardCommand $command): ProcessCard
    {
        $chat = $this->chat->resolve();

        return $chat->createProcessCard($command->runId);
    }
}
