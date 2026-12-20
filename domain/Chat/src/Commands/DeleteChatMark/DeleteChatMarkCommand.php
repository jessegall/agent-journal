<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\DeleteChatMark;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Models\ChatMark;

/**
 * Takes a mark away from its chat.
 *
 * @extends ChatCommand<null>
 */
#[InternalCommand]
final readonly class DeleteChatMarkCommand extends ChatCommand
{
    public function __construct(
        #[Target(ChatMark::class)]
        public string $markId,
    ) {}
}
