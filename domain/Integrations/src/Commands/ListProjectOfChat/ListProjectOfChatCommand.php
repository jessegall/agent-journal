<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\ListProjectOfChat;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Options\Option;
use Domain\Integrations\Commands\IntegrationAccountCommand;

/**
 * Keeps that a user gave a project to a chat, and puts its repository on the list of that chat.
 *
 * @extends IntegrationAccountCommand<null>
 */
#[InternalCommand]
final readonly class ListProjectOfChatCommand extends IntegrationAccountCommand
{
    /**
     * @param  string  $inboxId
     * @param  string  $projectId
     * @param  string  $userId
     * @param  Option<string>  $repository  its address; none for a project without one
     */
    public function __construct(
        public string $inboxId,
        public string $projectId,
        public string $userId,
        public Option $repository,
    ) {}
}
