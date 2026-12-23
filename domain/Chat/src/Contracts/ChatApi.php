<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Chat;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Profiles\Contracts\HiddenProfile;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Http\UploadedFile;

/**
 * What other domains do with a chat: start one, dock their own records in it, and mark what their actions did in the chat
 * of the run that did it.
 */
#[Bind(Chat\ChatApi::class)]
interface ChatApi extends DomainApi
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
     * @param  Option<RecordReference>  $openedRecord  the record the line opens in place of a dialog; none for a dialog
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
        Option $openedRecord = new None(),
    ): void;

    /**
     * Docks the record in the chat, with its mark first when the card only shows beside one; nothing happens when it was
     * docked there before or there is no room.
     */
    public function dock(string $inboxId, RecordReference $record): void;

    /**
     * Docks the record in the chat, or shows its card there again when it was closed.
     */
    public function dockAgain(string $inboxId, RecordReference $record): void;

    /**
     * Closes every card of the record in every chat.
     *
     * @param  RecordReference  $record
     * @return void
     */
    public function undock(RecordReference $record): void;

    /**
     * Creates a chat with a new agent on the account, and gives back its inbox and its agent.
     *
     * @param  string  $accountId
     * @param  string  $label
     * @param  string  $model
     * @param  string  $effort
     * @param  class-string<Driver>|Option<class-string<Driver>>|null  $driver  the account's chat driver when left out
     * @param  RecordReference|Option<RecordReference>|null  $subject  the record the chat is about, which its agent is told; none for any other chat
     * @param  HiddenProfile|Option<HiddenProfile>|null  $hiddenProfile  the profile the agent works by, which no list offers
     * @param  string|Option<string>|null  $message  the first message; none for a chat that starts empty
     * @param  list<UploadedFile>  $files  the files given with that message
     * @return StartedConversationData
     */
    public function createChat(
        string $accountId,
        string $label,
        string $model,
        string $effort,
        string|Option|null $driver = null,
        RecordReference|Option|null $subject = null,
        HiddenProfile|Option|null $hiddenProfile = null,
        string|Option|null $message = null,
        array $files = [],
    ): StartedConversationData;

    /**
     * Writes the message once in the chat, where it shows the record, as the actor who is acting; nothing when the chat does
     * not show the record or it was answered there before.
     */
    public function writeReply(string $inboxId, RecordReference $record, string $body): void;
}
