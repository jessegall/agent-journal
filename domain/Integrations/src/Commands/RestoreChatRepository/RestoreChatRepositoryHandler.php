<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RestoreChatRepository;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Models\ChatRepository;

#[Handles(RestoreChatRepositoryCommand::class)]
final readonly class RestoreChatRepositoryHandler extends CommandHandler
{
    /**
     * Puts it back.
     */
    public function handle(ChatRepository $repository): ChatRepository
    {
        $repository->restore();

        return $repository;
    }
}
