<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RemoveChatRepository;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Models\ChatRepository;

#[Handles(RemoveChatRepositoryCommand::class)]
final readonly class RemoveChatRepositoryHandler extends CommandHandler
{
    /**
     * Takes it off.
     */
    public function handle(ChatRepository $repository, Actor $actor): ChatRepository
    {
        $repository->takeOff($actor);

        return $repository;
    }
}
