<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Chat\ChatApi;
use Domain\Chat\Docking\Contracts\Dockable;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Http\UploadedFile;
use Spatie\LaravelData\Optional;

/**
 * What other domains do with a chat: start one, dock their own records in it, and mark what their actions did in the chat
 * of the run that did it.
 */
#[Bind(ChatApi::class)]
interface Chat extends DomainApi
{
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
    ): void;

    /**
     * Docks the dockable's record in the chat; nothing happens when it was docked there before or there is no room.
     */
    public function dock(string $inboxId, Dockable $dockable): void;

    /**
     * Closes every card of the record in every chat.
     *
     * @param  RecordReference  $record
     * @return void
     */
    public function undock(RecordReference $record): void;

    /**
     * Creates a chat with a new agent on the account, and gives back the id of its inbox.
     *
     * @param  string  $accountId
     * @param  string  $label
     * @param  string  $model
     * @param  string  $effort
     * @param  class-string<Driver>|Optional  $driver
     * @param  RecordReference|Option<RecordReference>|null  $subject  the record the chat is about, which its agent is told; none for any other chat
     * @return string the id of the chat's inbox
     */
    public function createChat(
        string $accountId,
        string $label,
        string $model,
        string $effort,
        string|Optional $driver = new Optional(),
        RecordReference|Option|null $subject = null,
    ): string;

    /**
     * Shows a new record in the chat: its mark, and then its card in the chat's dock.
     */
    public function showRecord(string $inboxId, Dockable $dockable): void;

    /**
     * The id of the chat that shows the record by its mark; none when the record is shown in no chat.
     *
     * @param  RecordReference  $record
     * @return Option<string>
     */
    public function chatIdShowing(RecordReference $record): Option;

    /**
     * Writes the message once in the chat that shows the record, as the actor who is acting; a record shown in no chat is
     * left alone, and so is one that was answered there before.
     */
    public function writeReply(RecordReference $record, string $body): void;

    /**
     * Starts a chat about the record, with the message as its first, on an agent of the hidden profile. The agent runs on
     * the newest account the journal holds, and the profile gets that account's program, model and effort.
     *
     * @param  RecordReference  $subject
     * @param  string  $label  the chat's name
     * @param  string  $profileKey  the key the hidden profile is found by
     * @param  array<string, mixed>  $profile  the values of the hidden profile, without what its agent runs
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
    ): string;
}
