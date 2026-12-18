<?php

declare(strict_types=1);

namespace Domain\Chat;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Projects\Enums\FolderMode;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Http\Pages\Enums\MarkStep;
use Domain\Chat\Commands\CreateChat\CreateChatCommand;
use Domain\Chat\Commands\CreateMarkReply\CreateMarkReplyCommand;
use Domain\Chat\Commands\DockRecord\DockRecordCommand;
use Domain\Chat\Commands\ShowRecord\ShowRecordCommand;
use Domain\Chat\Commands\UndockItems\UndockItemsCommand;
use Domain\Chat\Data\CreateChatData;
use Domain\Chat\Data\CreateMarkReplyData;
use Domain\Chat\Data\FirstMessageData;
use Domain\Chat\Data\HiddenProfileData;
use Domain\Chat\Data\UndockItemsData;
use Domain\Chat\Docking\Contracts\Dockable;
use Domain\Chat\Dto\MarkContent;
use Domain\Chat\Dto\MarkSource;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\MarkRegistry;
use Domain\Chat\Support\ProfileAccountResolver;
use Domain\Chat\Support\RecordChatReader;
use Illuminate\Http\UploadedFile;
use Spatie\LaravelData\Optional;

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
     * Writes the mark of one occurrence of the domain's action, once, in the chat the run works in, with its safe words
     * and the private content its dialog opens; a run of anything but a chat gets none.
     *
     * @param  RunOrigin  $origin  the run the action happened in
     * @param  class-string  $writer  the class that writes the mark
     * @param  string  $action  the action the mark is of, such as the tool
     * @param  string  $id  the id of the occurrence, which writes it once
     * @param  string  $key
     * @param  string  $preview  what anyone in the chat reads of it
     * @param  array<string, mixed>  $payload
     * @return void
     */
    public function mark(
        RunOrigin $origin,
        string $writer,
        string $action,
        string $id,
        string $key,
        string $preview,
        array $payload = [],
    ): void {
        $source = new MarkSource($origin, $writer, $action, MarkStep::Completed, $id);
        $content = new MarkContent($payload, new Some($preview));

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
     * @param  string  $label
     * @param  string  $model
     * @param  string  $effort
     * @param  Option<string>  $projectId  the project the agent works in; none for a chat without one
     * @param  Option<string>  $profileId  the profile the agent works by; none for an agent without one
     * @param  Option<RecordReference>  $subject  the record the chat is about, which its agent is told; none for any other chat
     * @param  FolderMode  $folderMode
     * @param  class-string<Driver>|Optional  $driver
     * @return string the id of the chat's inbox
     */
    public function createChat(
        string $accountId,
        string $label,
        string $model,
        string $effort,
        Option $projectId = new None(),
        Option $profileId = new None(),
        Option $subject = new None(),
        FolderMode $folderMode = FolderMode::ProjectFolder,
        string|Optional $driver = new Optional(),
    ): string {
        $data = CreateChatData::from(
            [
                'label' => $label,
                'model' => $model,
                'effort' => $effort,
                'folderMode' => $folderMode,
                'driver' => $driver,
            ],
        );
        $command = new CreateChatCommand($accountId, $data, $projectId, $profileId, $subject);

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
        return ChatMark::query()
            ->forRecord($record)
            ->option()
            ->map(static fn (ChatMark $mark): string => $mark->inbox_id);
    }

    /**
     * Writes the message once in the chat that shows the record, as the actor who is acting; a record shown in no chat is
     * left alone, and so is one that was answered there before.
     */
    public function writeReply(RecordReference $record, string $body): void
    {
        $message = CreateMarkReplyData::from(['body' => $body]);

        foreach (ChatMark::query()->forRecord($record)->option() as $mark) {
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
     * @return string the id of the new chat
     */
    public function startSubjectChat(
        RecordReference $subject,
        string $label,
        string $profileKey,
        array $profile,
        string $body,
        array $files,
    ): string {
        $hidden = HiddenProfileData::from(['key' => $profileKey, 'profile' => $profile]);
        $chosen = $this->accounts->resolve($hidden->profile);
        $message = FirstMessageData::from(['body' => $body, 'files' => $files]);

        $command = new CreateChatCommand(
            $chosen->accountId,
            CreateChatData::from(['label' => $label, 'model' => $chosen->model, 'effort' => $chosen->effort]),
            None::create(),
            None::create(),
            new Some($subject),
            new Some($hidden),
            new Some($message),
        );

        return $this->commands->dispatch($command)->id;
    }

    /**
     * The ids of the chats about the record; Inboxes says which of them an actor is in.
     *
     * @param  RecordReference  $record
     * @return list<string>
     */
    public function chatIdsOf(RecordReference $record): array
    {
        return $this->recordChats->chatIdsOf($record);
    }

    /**
     * Whether the chat is one about the record.
     */
    public function isChatOf(RecordReference $record, string $inboxId): bool
    {
        return $this->recordChats->isChatOf($record, $inboxId);
    }
}
