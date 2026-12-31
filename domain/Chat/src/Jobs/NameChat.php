<?php

declare(strict_types=1);

namespace Domain\Chat\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Drivers\Contracts\DisposableAgent;
use App\Engine\Drivers\Exceptions\DisposableAgentRefused;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Jobs\Middleware\ReturnWhileImageIsBuilt;
use App\Engine\SystemLog\Data\RecordSystemLogEntryData;
use Domain\Chat\Dto\ChatNameReply;
use Domain\Chat\Support\FirstWordsName;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\MessageFilters;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Str;
use Psr\Log\LoggerInterface;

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
     * How many characters of the names of its files the agent reads.
     */
    private const int FILES_LENGTH_LIMIT = 500;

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

    /**
     * How long, in seconds, the job of a killed worker holds back the next one.
     */
    public int $uniqueFor = 1800;

    public function __construct(
        public readonly string $inboxId,
        public readonly string $messageId,
        public readonly int $labelRevision,
    ) {}

    /**
     * A chat is named once at a time, also when a second message is written before it has its name.
     */
    public function uniqueId(): string
    {
        return $this->inboxId;
    }

    /**
     * Another worker may build the image of the agent at this moment.
     *
     * @return list<class-string>
     */
    public function middleware(): array
    {
        return [ReturnWhileImageIsBuilt::class];
    }

    /**
     * Gives the chat the name, or the message's first words when no name comes, as without an account for the chat's
     * user; a name it was given meanwhile stays, and is not paid for when it came first.
     */
    public function handle(
        InboxesApi $inboxes,
        DisposableAgent $disposableAgent,
        LoggerInterface $log,
        FirstWordsName $firstWordsName,
    ): void {
        foreach ($this->unnamedChat($inboxes) as $inbox) {
            $this->nameAfterMessage($inbox, $inboxes, $disposableAgent, $log, $firstWordsName);
        }
    }

    /**
     * Asks a name for the message, on an account of the chat's user.
     */
    private function nameAfterMessage(
        InboxContract $inbox,
        InboxesApi $inboxes,
        DisposableAgent $disposableAgent,
        LoggerInterface $log,
        FirstWordsName $firstWordsName,
    ): void {
        $revision = new Some($this->labelRevision);
        $requestKey = new Some("chat-name:{$this->inboxId}");

        foreach ($this->messageOf($inboxes) as $message) {
            $prompt = self::promptOf($message);
            $firstWords = ChatNameReply::ofFirstWords($message);

            try {
                $answer = $disposableAgent->ask($prompt, ChatNameReply::class, $requestKey, $inbox->ownerActorId);
            } catch (DisposableAgentRefused $refused) {
                $log->warning('A chat was not named.', [
                    'inbox' => $this->inboxId,
                    'reason' => $refused->getMessage(),
                    RecordSystemLogEntryData::COULD_NOT_WORK => true,
                ]);

                $firstWordsName->give($this->inboxId, $this->messageId, $this->labelRevision);

                return;
            }

            $reply = $answer->getOrElse($firstWords);

            if ($this->unnamedChat($inboxes)->isDefined()) {
                $inboxes->rename($this->inboxId, $reply->name, $revision);
            }
        }
    }

    /**
     * The chat, while it is there with the name it had when this was asked.
     *
     * @param  InboxesApi  $inboxes
     * @return Option<InboxContract>
     */
    private function unnamedChat(InboxesApi $inboxes): Option
    {
        return $inboxes->findById($this->inboxId)
            ->filter(fn (InboxContract $inbox): bool => $inbox->labelRevision === $this->labelRevision);
    }

    /**
     * The message with its files, if it is still there.
     *
     * @param  InboxesApi  $inboxes
     * @return Option<MessageContract>
     */
    private function messageOf(InboxesApi $inboxes): Option
    {
        $filters = MessageFilters::inInbox($this->inboxId)->only([$this->messageId])->withQuoteAndFiles();
        $messages = $inboxes->findMessages($filters);

        return Option::fromValue($messages->first());
    }

    /**
     * What the disposable agent is given: the request for a name, with the message and the names of its files.
     */
    private static function promptOf(MessageContract $message): string
    {
        return __('chat.prompts.name', [
            'message' => Str::limit($message->body, self::MESSAGE_LENGTH_LIMIT),
            'files' => Str::limit(
                $message->attachedUploads()->pluck('name')->implode(', '),
                self::FILES_LENGTH_LIMIT,
            ),
        ]);
    }
}
