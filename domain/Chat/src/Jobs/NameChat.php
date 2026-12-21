<?php

declare(strict_types=1);

namespace Domain\Chat\Jobs;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Drivers\Contracts\DisposableAgent;
use App\Engine\Options\Option;
use Domain\Chat\Dto\ChatNameReply;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\MessageFilters;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Names a chat in a few words of a disposable agent, which reads the chat's first message.
 */
final class NameChat implements Job, ShouldBeUnique, ShouldQueue
{
    /**
     * How many characters of the message the agent reads.
     */
    private const int MESSAGE_LENGTH_LIMIT = 2000;

    /**
     * The agent takes some ten seconds, so it runs with the workers for long work and holds no ordinary job.
     */
    public string $connection = 'images';

    /**
     * The queue those workers read.
     */
    public string $queue = 'images';

    /**
     * It is tried once: a chat takes its first words when no better name comes.
     */
    public int $tries = 1;

    /**
     * How long, in seconds, it may take.
     */
    public int $timeout = 80;

    public function __construct(
        public readonly string $inboxId,
        public readonly string $messageId,
    ) {}

    /**
     * A chat is named once at a time, also when a second message is written before it has its name.
     */
    public function uniqueId(): string
    {
        return $this->inboxId;
    }

    /**
     * Gives the chat the name, or the message's first words when no name comes; a name it was given meanwhile stays.
     */
    public function handle(InboxesApi $inboxes, CurrentActor $current, DisposableAgent $disposableAgent): void
    {
        foreach ($this->messageOf($inboxes, $current) as $message) {
            $prompt = self::promptOf($message);
            $firstWords = ChatNameReply::ofFirstWords($message);
            $reply = $disposableAgent->ask($prompt, ChatNameReply::class)->getOrElse($firstWords);

            if ($this->isUnnamed($inboxes)) {
                $inboxes->rename($this->inboxId, $reply->name);
            }
        }
    }

    /**
     * Whether the chat is still there without a name.
     */
    private function isUnnamed(InboxesApi $inboxes): bool
    {
        foreach ($inboxes->findById($this->inboxId) as $inbox) {
            return $inbox->label === __('chat.unnamed');
        }

        return false;
    }

    /**
     * The message with its files; reading it here opens it for nobody.
     *
     * @param  InboxesApi  $inboxes
     * @param  CurrentActor  $current
     * @return Option<MessageContract>
     */
    private function messageOf(InboxesApi $inboxes, CurrentActor $current): Option
    {
        $filters = MessageFilters::inInbox($this->inboxId)->only([$this->messageId])->withQuoteAndFiles();
        $messages = $current->withoutActor(static fn (): Collection => $inboxes->findMessages($filters));

        return Option::fromValue($messages->first());
    }

    /**
     * What the disposable agent is given: the request for a name, with the message and the names of its files.
     */
    private static function promptOf(MessageContract $message): string
    {
        return __('chat.prompts.name', [
            'message' => Str::limit($message->body, self::MESSAGE_LENGTH_LIMIT),
            'files' => $message->attachedUploads()->pluck('name')->implode(', '),
        ]);
    }
}
