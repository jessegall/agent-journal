<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\TurnCompactionMark;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Resources\ChatMarkResource;

/**
 * Turns the line of a compaction into the line of another stage of it.
 *
 * @extends ChatCommand<ChatMarkResource>
 */
#[InternalCommand]
final readonly class TurnCompactionMarkCommand extends ChatCommand
{
    public function __construct(
        #[Target(ChatMark::class)]
        public string $markId,
        public string $markKey,
    ) {}
}
