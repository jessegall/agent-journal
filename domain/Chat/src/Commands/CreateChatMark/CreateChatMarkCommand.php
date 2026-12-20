<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateChatMark;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Models\DriverRunHookCall;
use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Resources\ChatMarkResource;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Draws a mark in a chat about what the actor is doing.
 *
 * @extends ChatCommand<ChatMarkResource>
 */
#[InternalCommand]
final readonly class CreateChatMarkCommand extends ChatCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $inboxId
     * @param  CreateChatMarkData  $data
     * @param  Option<string>  $runId  the run of the tool call; none for a mark of no tool call
     * @param  Option<string>  $toolCallId  the tool call the mark shows; none for any other mark
     */
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        public CreateChatMarkData $data,
        #[Target(DriverRun::class)]
        public Option $runId = new None(),
        #[Child(DriverRunHookCall::class, under: new Some('runId'))]
        public Option $toolCallId = new None(),
    ) {}
}
