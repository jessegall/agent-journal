<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\DeleteChatMark;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Models\ChatMark;

/**
 * Takes a mark away from its chat.
 */
final readonly class DeleteChatMarkCommand extends ChatCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(ChatMark::class)]
        public string $markId,
    ) {}
}
