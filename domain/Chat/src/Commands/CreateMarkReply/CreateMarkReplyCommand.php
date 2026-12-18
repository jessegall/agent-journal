<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateMarkReply;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Contracts\InternalCommand;
use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Data\CreateMarkReplyData;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Resources\ChatMarkResource;

/**
 * Writes a reply once in the chat of a record's mark, as the acting actor.
 *
 * @extends ChatCommand<ChatMarkResource>
 */
#[Atomic]
final readonly class CreateMarkReplyCommand extends ChatCommand implements InternalCommand
{
    public function __construct(
        #[Target(ChatMark::class)]
        public string $markId,
        public CreateMarkReplyData $data,
    ) {}
}
