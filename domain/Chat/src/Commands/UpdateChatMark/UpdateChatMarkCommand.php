<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\UpdateChatMark;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Data\UpdateChatMarkData;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Resources\ChatMarkResource;

/**
 * Adds a detail to a chat mark, or gives a detail it has a new value.
 *
 * @extends ChatCommand<ChatMarkResource>
 */
#[InternalCommand]
final readonly class UpdateChatMarkCommand extends ChatCommand
{
    public function __construct(
        #[Target(ChatMark::class)]
        public string $markId,
        public UpdateChatMarkData $data,
    ) {}
}
