<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Projects\Contracts\WorkspaceMode;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Chat;
use Domain\Chat\Data\StartedChatData;
use Domain\Core\Agents\Contracts\AgentPlace;
use Domain\Core\Inboxes\Enums\InboxListing;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Http\UploadedFile;

/**
 * What other domains do with a chat: start one, dock their own records in it, and mark what their actions did in the chat
 * of the run that did it.
 */
#[Scoped]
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
     * Shows the record in the chat at the place it came up, drawn by its own domain; one that joins a record the chat
     * shows already gets no place of its own.
     *
     * @param  string  $inboxId
     * @param  RecordReference  $record
     * @return void
     */
    public function markRecord(string $inboxId, RecordReference $record): void;

    /**
     * Docks the record in the chat, with its mark first when the card only shows beside one; nothing happens when it was
     * docked there before or there is no room.
     */
    public function dockRecord(string $inboxId, RecordReference $record): void;

    /**
     * Docks the record in the chat, or shows its card there again when it was closed.
     */
    public function createDockItem(string $inboxId, RecordReference $record): void;

    /**
     * Closes every card of the record in every chat.
     *
     * @param  RecordReference  $record
     * @return void
     */
    public function undockRecord(RecordReference $record): void;

    /**
     * Shows the changed card of the record on the open pages of every chat that has it.
     */
    public function showRecordCards(RecordReference $record): void;

    /**
     * Creates a chat with a new agent on the account, and gives back its inbox and its agent.
     *
     * @param  string  $accountId
     * @param  string  $label
     * @param  string  $model
     * @param  string  $effort
     * @param  list<UploadedFile>  $files  the files given with the first message
     * @param  Option<RecordReference>  $subject  the record the chat is about
     * @param  Option<NewAgentSetup>  $setup  what the calling domain does with the agent before it starts
     * @param  Option<string>  $message  the first message; none for a chat that starts empty
     * @param  Option<AgentPlace>  $place  where the agent runs; none for the server of the journal
     * @param  Option<string>  $project  the project the agent works in; none for a chat without one
     * @param  Option<string>  $profile  the id of the profile the agent works by; the model and effort given stay. A
     *                                   profile nobody can choose is refused, as is one while profiles are switched off
     * @param  Option<WorkspaceMode>  $workspace  a worktree on the server requires a project
     * @param  Option<class-string<Domain>>  $extensionDomain  a domain of the extension that makes the chat, kept with it
     * @param  Option<InboxListing>  $listing  whether that chat stands in the lists; none for listed
     * @return StartedChatData
     */
    public function createChat(
        string $accountId,
        string $label,
        string $model,
        string $effort,
        array $files = [],
        Option $subject = new None(),
        Option $setup = new None(),
        Option $message = new None(),
        Option $place = new None(),
        Option $project = new None(),
        Option $profile = new None(),
        Option $workspace = new None(),
        Option $extensionDomain = new None(),
        Option $listing = new None(),
    ): StartedChatData;

    /**
     * Takes the lines that show the records out of the chat, once the records are gone.
     *
     * @param  string  $inboxId
     * @param  list<RecordReference>  $records
     * @return void
     */
    public function removeRecordMarks(string $inboxId, array $records): void;

    /**
     * Removes the marks of deleted records from every chat.
     *
     * @param  list<RecordReference>  $records
     */
    public function removeDeletedRecordMarks(array $records): void;

    /**
     * Takes the actor's page that waits for a chat in the project to the chat, and answers whether a page shows it.
     */
    public function openInWaitingPage(string $actorId, string $projectId, string $inboxId): bool;
}
