<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\WriteTaggedWords;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Models\DriverRun;
use Carbon\CarbonInterface;
use Domain\Core\Inboxes\Commands\MessageCommand;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Dto\TaggedReplyText;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Replies\TaggedReply;
use Override;

/**
 * Writes words with reply commands that an agent wrote while its turn goes on: each block in the inbox it names, and the
 * rest in the inbox the turn works in.
 *
 * @extends MessageCommand<mixed>
 */
#[InternalCommand]
final readonly class WriteTaggedWordsCommand extends MessageCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $inboxId
     * @param  string  $runId  the run whose turn wrote the words
     * @param  CreateMessageData  $data
     * @param  list<string>  $turnIds  the messages the turn took
     * @param  Option<CarbonInterface>  $writtenAt  when the agent began them, where they then stand; none for now
     * @param  Option<string>  $key  the key they are sent under, the same each time, so they are written once
     * @param  Option<string>  $writtenForActorId  the agent whose message started the turn the rest opens
     */
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        #[Target(DriverRun::class)]
        public string $runId,
        public CreateMessageData $data,
        public array $turnIds = [],
        public Option $writtenAt = new None(),
        public Option $key = new None(),
        public Option $writtenForActorId = new None(),
    ) {}

    /**
     * The inboxes the words name with the reply command.
     */
    #[Override]
    public function furtherRootIds(): array
    {
        return [Inbox::class => array_column($this->taggedText()->replies, 'inboxId')];
    }

    /**
     * The words, split at each reply command in them.
     */
    public function taggedText(): TaggedReplyText
    {
        return new TaggedReply()->textOf($this->data->body);
    }
}
