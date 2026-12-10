<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\OpenProcessCard;

use App\Deprecated\Support\Resolver\Attributes\Lock;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Models\Chat;
use Domain\Chat\Models\ProcessCard;
use Domain\Chat\Resolvers\ChatResolver;

/**
 * Makes the run's card in the chat its fact names.
 *
 * @deprecated
 */
final readonly class OpenProcessCardHandler extends ChatCommandHandler
{
    /**
     * @param  ChatResolver<Chat>  $chat
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ChatResolver $chat,

    ) {}

    public function handle(OpenProcessCardCommand $command): ProcessCard
    {
        $chat = $this->chat->byId($command->address->inbox->id)->resolve();

        return $chat->createProcessCard($command->runId);
    }
}
