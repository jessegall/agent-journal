<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\RefuseChatMark;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Contracts\InternalCommand;
use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Data\RefuseChatMarkData;
use Domain\Chat\Models\ChatMark;

/**
 * Marks the tool call a mark shows as refused by the journal, with the reason.
 */
final readonly class RefuseChatMarkCommand extends ChatCommand implements InternalCommand
{
    public function __construct(
        #[Target(ChatMark::class)]
        public string $markId,
        public RefuseChatMarkData $data,
    ) {}
}
