<?php

declare(strict_types=1);

namespace Domain\Chat;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\CreateChat\CreateChatCommand;
use Domain\Chat\Commands\CreateMarkReply\CreateMarkReplyCommand;
use Domain\Chat\Commands\DockRecord\DockRecordCommand;
use Domain\Chat\Commands\ShowRecord\ShowRecordCommand;
use Domain\Chat\Commands\UndockItems\UndockItemsCommand;
use Domain\Chat\Data\CreateChatData;
use Domain\Chat\Data\HiddenProfileData;
use Domain\Chat\Data\UndockItemsData;
use Domain\Chat\Docking\Contracts\Dockable;
use Domain\Chat\Dto\MarkContent;
use Domain\Chat\Dto\MarkSource;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\MarkRegistry;
use Domain\Chat\Support\ProfileAccountResolver;
use Domain\Chat\Support\RecordChatReader;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Profiles\Data\CreateProfileData;
use Illuminate\Http\UploadedFile;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * What other domains do with Chat: dock their own records in a chat, and mark what their actions did in the chat of
 * the run that did it.
 */
final readonly class ChatApi implements DomainApi
{
    public function __construct(
        private CommandBus $commands,
        private RecordChatReader $recordChats,
        private ProfileAccountResolver $accounts,
        private MarkRegistry $marks,
    ) {}

    /**
     * Writes the mark of one occurrence of the domain's action, once, in the chat the source's run works in, with its
     * safe words and the private content its dialog opens; a run of anything but a chat gets none.
     */
    public function mark(MarkSource $source, string $key, MarkContent $content): void
    {
        foreach ($this->marks->commandOf($source, $key, $content) as $command) {
            $this->commands->dispatch($command);
        }
    }

    /**
     * Docks the dockable's record in the chat; nothing happens when it was docked there before or there is no room.
     */
    public function dock(string $inboxId, Dockable $dockable): void
    {
        $this->commands->dispatch(new DockRecordCommand($inboxId, $dockable));
    }

    /**
     * Closes every card of the record in every chat.
     *
     * @param  RecordReference  $record
     * @return void
     */
    public function undock(RecordReference $record): void
    {
        $this->commands->dispatch(new UndockItemsCommand($record->toText(), UndockItemsData::now()));
    }

    /**
     * Creates a chat with a new agent on the account, and gives back the id of its inbox.
     *
     * @param  string  $accountId
     * @param  CreateChatData  $data
     * @param  Option<string>  $projectId  the project the agent works in; none for a chat without one
     * @param  Option<string>  $profileId  the profile the agent works by; none for an agent without one
     * @param  Option<RecordReference>  $subject  the record the chat is about, which its agent is told; none for any other chat
     * @return string
     */
    public function createChat(
        string $accountId,
        CreateChatData $data,
        Option $projectId,
        Option $profileId,
        Option $subject,
    ): string {
        $command = new CreateChatCommand($accountId, $data, $projectId, $profileId, $subject, None::create(), None::create());

        return $this->commands->dispatch($command)->id;
    }

    /**
     * Shows a new record in the chat: its mark, and then its card in the chat's dock.
     */
    public function showRecord(string $inboxId, Dockable $dockable): void
    {
        $this->commands->dispatch(new ShowRecordCommand($inboxId, $dockable));
    }

    /**
     * The id of the chat that shows the record by its mark; none when the record is shown in no chat.
     *
     * @param  RecordReference  $record
     * @return Option<string>
     */
    public function chatIdShowing(RecordReference $record): Option
    {
        return ChatMark::query()->ofRecord($record)->option()->map(static fn (ChatMark $mark): string => $mark->inbox_id);
    }

    /**
     * Writes the message once in the chat that shows the record, as the actor who is acting; a record shown in no chat is
     * left alone, and so is one that was answered there before.
     */
    public function writeReply(RecordReference $record, CreateMessageData $message): void
    {
        foreach (ChatMark::query()->ofRecord($record)->option() as $mark) {
            $this->commands->dispatch(new CreateMarkReplyCommand($mark->id, $message));
        }
    }

    /**
     * Starts a chat about the record, with the message as its first, on an agent of the hidden profile.
     *
     * @param  RecordReference  $subject
     * @param  string  $label  the chat's name
     * @param  string  $profileKey  the key the hidden profile is found by
     * @param  array<string, mixed>  $profile  the values of the hidden profile
     * @param  string  $body  the first message
     * @param  list<UploadedFile>  $files  the files given with it
     * @return string the id of the chat
     */
    public function startSubjectChat(
        RecordReference $subject,
        string $label,
        string $profileKey,
        array $profile,
        string $body,
        array $files,
    ): string {
        $profileData = CreateProfileData::from($profile);
        $chosen = $this->accounts->resolve($profileData);

        $chat = CreateChatData::from(['label' => $label, 'model' => $chosen->model, 'effort' => $chosen->effort]);

        $message = CreateMessageData::from(['body' => $body, 'files' => $files]);
        $hidden = HiddenProfileData::from(['key' => $profileKey, 'profile' => $profileData]);

        $command = new CreateChatCommand(
            $chosen->accountId,
            $chat,
            None::create(),
            None::create(),
            new Some($subject),
            new Some($hidden),
            new Some($message),
        );

        return $this->commands->dispatch($command)->id;
    }

    /**
     * The id of the newest chat about the record the actor is in; none when there is none.
     *
     * @param  RecordReference  $record
     * @param  Actor  $actor
     * @return Option<string>
     */
    public function newestChatIdOf(RecordReference $record, Actor $actor): Option
    {
        return $this->recordChats->newestOf($record, $actor)->map(static fn (Inbox $inbox): string => $inbox->id);
    }

    /**
     * Whether the chat is one about the record.
     */
    public function isChatOf(RecordReference $record, string $inboxId): bool
    {
        return $this->recordChats->isChatOf($record, $inboxId);
    }
}
