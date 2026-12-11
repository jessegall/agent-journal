<?php

declare(strict_types=1);

namespace Domain\Chat;

use App\Drivers\HookPayload;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\KeyedActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Enums\AccountProvider;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Drivers\DriverRegistry;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Resources\DriverRunHookCallResource;
use App\Models\User;
use Domain\Actors\ActorsStore;
use Domain\Agents\AgentsStore;
use Domain\Agents\Data\CreateAgentData;
use Domain\Agents\Models\Agent;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Commands\DeleteChatMark\DeleteChatMarkCommand;
use Domain\Chat\Data\ChatActivityData;
use Domain\Chat\Data\ChatAgentBarData;
use Domain\Chat\Data\ChatAgentData;
use Domain\Chat\Data\ChatAgentSettingData;
use Domain\Chat\Data\ChatAuthorData;
use Domain\Chat\Data\ChatEntryData;
use Domain\Chat\Data\ChatFileEditData;
use Domain\Chat\Data\ChatStopData;
use Domain\Chat\Data\ChatTabData;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Dtos\NewChatChoices;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Resources\ChatMarkResource;
use Domain\Inboxes\Data\CreateInboxData;
use Domain\Inboxes\Data\CreateMessageData;
use Domain\Inboxes\Data\CreateUploadData;
use Domain\Inboxes\Data\UpdateInboxMemberData;
use Domain\Inboxes\Enums\Reaction;
use Domain\Inboxes\InboxesStore;
use Domain\Inboxes\Models\Inbox;
use Domain\Inboxes\Models\Message;
use Domain\Inboxes\Models\Upload;
use Domain\Questions\Data\UpdateQuestionData;
use Domain\Questions\Enums\QuestionStatus;
use Domain\Questions\Models\Question;
use Domain\Questions\QuestionsStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Optional;

/**
 * The reads and writes of the Chat domain.
 */
final readonly class ChatStore
{
    /**
     * How a driver run that answers an inbox names its subject, before the inbox's id.
     */
    public const string INBOX_SUBJECT_PREFIX = 'inbox:';

    /**
     * The most tool requests a chat's side panel lists, and the most chats its tabs show.
     */
    private const int ACTIVITY_LIMIT = 50;

    private const int TAB_LIMIT = 12;

    /**
     * The words of the agent bar under the composer.
     */
    private const string IDLE = 'Idle';

    private const string MENU_LABEL = 'Agent menu';

    private const string OPEN_AGENT_LABEL = 'Open the agent';

    private const string ACTIVITY_LABEL = 'Recent activity';

    private const string TERMINAL_LABEL = 'Terminal';

    private const string MODEL_LABEL = 'Model';

    private const string EFFORT_LABEL = 'Effort';

    public function __construct(
        private CommandBus $commands,
        private InboxesStore $inboxes,
        private AgentsStore $agents,
        private ActorsStore $actors,
        private DriverRegistry $drivers,
        private QuestionsStore $questions,
    ) {}

    // ----------[ Reads ]----------

    /**
     * The chat of an inbox as the viewer sees it: its messages and marks in the order they happened, oldest first.
     *
     * @return list<ChatEntryData>
     */
    public function entriesOf(string $inboxId, Actor $viewer): array
    {
        $inbox = $this->inboxes->findOrFail($inboxId);
        $messageModels = $this->inboxes->messagesOf($inbox);
        $markModels = ChatMark::query()->inInboxOldestFirst($inboxId)->get();
        $authors = $this->entryFactoryFor($viewer, $inbox, $messageModels, $markModels);

        return self::entriesInOrder($authors, $messageModels, $markModels);
    }

    /**
     * The bar under the chat's composer: what its agent is doing now and the agent its menu opens.
     */
    public function agentBarOf(string $inboxId): ChatAgentBarData
    {
        $inbox = $this->inboxes->findOrFail($inboxId);
        $memberIds = $inbox->memberActorIds();
        $agents = $this->agents->forActorIds($memberIds)->keyBy('actor_id')->all();
        $agent = self::agentOf($inbox, $agents)->map($this->chatAgentOf(...));
        $isWorking = $this->isAgentWorkingIn($inboxId);
        $doing = $this->currentActivityOf($inboxId, $isWorking);
        $stop = $this->stopButtonOf($inboxId, $isWorking);

        return new ChatAgentBarData(
            $doing,
            $isWorking,
            $agent,
            self::MENU_LABEL,
            self::OPEN_AGENT_LABEL,
            self::ACTIVITY_LABEL,
            self::TERMINAL_LABEL,
            $stop,
        );
    }

    /**
     * The tools the agents answering the inbox asked to use, the newest first.
     *
     * @return list<ChatActivityData>
     */
    public function activityOf(string $inboxId): array
    {
        $runs = $this->runsOf($inboxId);
        $linesOfRuns = $runs->map(self::activitiesOfRun(...))->all();
        $lines = array_merge(...$linesOfRuns);

        return array_slice($lines, 0, self::ACTIVITY_LIMIT);
    }

    /**
     * The tools of one type the agents answering the inbox used, such as the subagents they started or the commands
     * they ran, the newest first.
     *
     * @return list<ChatActivityData>
     */
    public function toolCallsOf(string $inboxId, ToolType $type): array
    {
        $lines = [];

        foreach ($this->runsOf($inboxId) as $run) {
            $lines = [...$lines, ...self::toolCallsOfRun($run, $type)];
        }

        return array_slice($lines, 0, self::ACTIVITY_LIMIT);
    }

    /**
     * The files the agents answering the inbox changed, the newest first, each with its changed lines.
     *
     * @return list<ChatFileEditData>
     */
    public function fileEditsOf(string $inboxId): array
    {
        $edits = [];

        foreach ($this->runsOf($inboxId) as $run) {
            $edits = [...$edits, ...self::fileEditsOfRun($run)];
        }

        return array_slice($edits, 0, self::ACTIVITY_LIMIT);
    }

    /**
     * The first message of the chat the viewer has not read; none when the viewer has read them all.
     *
     * @return Option<string>
     */
    public function firstUnreadOf(string $inboxId, Actor $viewer): Option
    {
        $unreadIds = $this->inboxes->unreadMessageIdsOf($inboxId, $viewer);

        return Option::fromArraysValue($unreadIds, 0);
    }

    /**
     * Whether the chat's agent is at work, by the chat's newest mark.
     */
    public function isAgentWorkingIn(string $inboxId): bool
    {
        return $this->newestMarkOf($inboxId)->map(self::isWorkingMark(...))->getOrElse(false);
    }

    /**
     * Whether the chat's newest mark says its agent's turn was stopped.
     */
    public function isTurnStoppedIn(string $inboxId): bool
    {
        return $this->newestMarkOf($inboxId)->map(self::isStoppedMark(...))->getOrElse(false);
    }

    /**
     * Whether the actor is an agent.
     */
    public function isAgent(string $actorId): bool
    {
        return $this->agents->forActorIds([$actorId])->isNotEmpty();
    }

    /**
     * The chat a run's subject names; none for a run that works for something other than a chat.
     *
     * @return Option<string>
     */
    public static function chatIdOfSubject(string $subject): Option
    {
        if (! str_starts_with($subject, self::INBOX_SUBJECT_PREFIX)) {
            return None::create();
        }

        $prefixLength = strlen(self::INBOX_SUBJECT_PREFIX);

        return new Some(substr($subject, $prefixLength));
    }

    /**
     * The chat the actor last worked in; none for an actor that never worked in one.
     *
     * @return Option<string>
     */
    public function lastChatOf(string $actorId): Option
    {
        $run = DriverRun::query()
            ->ofActorWithSubjectPrefix($actorId, self::INBOX_SUBJECT_PREFIX)
            ->newestFirst()
            ->option();

        $subject = $run->map(self::subjectOfRun(...));

        return $subject->flatMap(self::chatIdOfSubject(...));
    }

    /**
     * The chats the actor is in, as the chat page's tabs: the newest few whose tab the actor did not close, oldest first,
     * so a new chat is the last tab.
     *
     * @return list<ChatTabData>
     */
    public function tabsOf(Actor $actor): array
    {
        $inboxes = $this->inboxes->newestShownWithUnreadCounts($actor, self::TAB_LIMIT);
        /**
         * @var list<string> $inboxIds
         */
        $inboxIds = $inboxes->modelKeys();
        $newestMarks = ChatMark::query()->newestPerInbox($inboxIds)->get()->keyBy('inbox_id')->all();
        /**
         * @var list<string> $memberIds
         */
        $memberIds = $inboxes->flatMap->memberActorIds()->unique()->values()->all();
        $agentsByActorId = $this->agents->forActorIds($memberIds)->keyBy('actor_id')->all();

        $oldestFirst = array_reverse($inboxes->all());

        return $this->tabsOfInboxes($oldestFirst, $newestMarks, $agentsByActorId);
    }

    // ----------[ Writes ]----------

    /**
     * Starts a new chat: creates its agent on the chosen account, model, effort and project, and a chat between the
     * actor and that agent, and gives back the chat's inbox id.
     */
    public function createChat(Actor $actor, NewChatChoices $data): string
    {
        $account = Account::query()->findOrFail($data->accountId);
        $participant = $this->newParticipant();
        $agentData = self::agentDataOf($data, $account);
        $this->agents->create($actor, $participant, $agentData);
        $members = [
            $actor,
            $participant,
        ];
        $inboxData = new CreateInboxData($data->label);

        return $this->inboxes->create($actor, $inboxData, $members)->id;
    }

    /**
     * Writes the actor's message in the chat with the files given with it, answering a message when it names one.
     *
     * @param  Option<string>  $answersMessageId
     * @param  list<UploadedFile>  $files
     */
    public function writeMessage(
        Actor $actor,
        string $inboxId,
        string $body,
        Option $answersMessageId,
        array $files,
    ): void {
        $uploadIds = [];

        foreach ($files as $file) {
            $upload = $this->inboxes->createUpload($actor, $inboxId, new CreateUploadData($file));
            $uploadIds[] = $upload->id;
        }

        $message = new CreateMessageData($body, $answersMessageId->getOrElse(null), $uploadIds);
        $this->inboxes->createMessage($actor, $inboxId, $message);
    }

    /**
     * A file given in the chat, read by one of its members.
     */
    public function uploadOf(Actor $viewer, string $inboxId, string $uploadId): Upload
    {
        return $this->inboxes->uploadOf($viewer, $inboxId, $uploadId);
    }

    /**
     * The message that carries an answer to a question back into the chat.
     */
    public static function answerTextOf(int $questionNumber, string $answer): string
    {
        return "Answer to question {$questionNumber}: {$answer}";
    }

    /**
     * Answers a question an agent asked in the chat, and writes the answer in the chat so the agent goes on with it.
     */
    public function answerQuestion(Actor $actor, string $inboxId, string $questionId, string $answer): void
    {
        $answered = new UpdateQuestionData(answer: $answer, status: QuestionStatus::Answered);
        $question = $this->questions->update($actor, $questionId, $answered);
        $body = self::answerTextOf($question->number, $answer);
        $this->writeMessage($actor, $inboxId, $body, None::create(), []);
    }

    /**
     * Gives a message of the chat the actor's reaction, or takes it back when the actor already gave it.
     */
    public function toggleReaction(Actor $actor, string $inboxId, string $messageId, Reaction $reaction): void
    {
        if ($this->inboxes->hasReaction($actor, $inboxId, $messageId, $reaction)) {
            $this->inboxes->removeReaction($actor, $inboxId, $messageId, $reaction);

            return;
        }

        $this->inboxes->addReaction($actor, $inboxId, $messageId, $reaction);
    }

    /**
     * Records the actor as a reader of every message of the chat it has not read, and opens its tab again.
     */
    public function markChatRead(Actor $actor, string $inboxId): void
    {
        foreach ($this->inboxes->unreadMessageIdsOf($inboxId, $actor) as $messageId) {
            $this->inboxes->readMessage($actor, $inboxId, $messageId);
        }

        if ($this->inboxes->isHiddenBy($actor, $inboxId)) {
            $this->inboxes->updateMember($actor, $inboxId, new UpdateInboxMemberData(isHidden: false));
        }
    }

    /**
     * Closes the actor's tab of the chat: the chat stays out of the tab bar until the actor opens it again.
     */
    public function closeTab(Actor $actor, string $inboxId): void
    {
        $this->inboxes->updateMember($actor, $inboxId, new UpdateInboxMemberData(isHidden: true));
    }

    /**
     * Creates a chat mark.
     */
    public function createMark(string $actorId, CreateChatMarkData $data): ChatMarkResource
    {
        return $this->commands->dispatch(new CreateChatMarkCommand($actorId, $data));
    }

    /**
     * Deletes the chat mark.
     */
    public function deleteMark(Actor $actor, string $markId): void
    {
        $this->commands->dispatch(new DeleteChatMarkCommand($actor->getKey(), $markId));
    }

    // ----------[ Internals ]----------

    /**
     * The entries of a chat's messages and marks, made with their authors, the earlier first.
     *
     * @param  Collection<int, Message>  $messageModels
     * @param  Collection<int, ChatMark>  $markModels
     * @return list<ChatEntryData>
     */
    private static function entriesInOrder(
        ChatEntryFactory $authors,
        Collection $messageModels,
        Collection $markModels,
    ): array {
        $messages = $messageModels->map($authors->entryOfMessage(...))->all();
        $marks = $markModels->map($authors->entryOfMark(...))->all();
        $entries = [
            ...$messages,
            ...$marks,
        ];

        usort($entries, self::earlierFirst(...));

        return $entries;
    }

    /**
     * The ids of the chat's messages some member other than the viewer has not read yet.
     *
     * @return list<string>
     */
    private function messageIdsUnreadByOthers(string $inboxId, Actor $viewer): array
    {
        $memberIds = $this->inboxes->memberIdsOf($inboxId);
        $otherIds = array_diff($memberIds, [$viewer->getKey()]);
        $unreadIds = [];

        foreach ($otherIds as $memberId) {
            $memberUnreadIds = $this->inboxes->unreadMessageIdsOf($inboxId, new KeyedActor($memberId));
            array_push($unreadIds, ...$memberUnreadIds);
        }

        return array_values(array_unique($unreadIds));
    }

    /**
     * The authors of a chat's messages and marks, as the viewer sees them.
     *
     * @param  Collection<int, Message>  $messages
     * @param  Collection<int, ChatMark>  $marks
     * @return ChatEntryFactory
     */
    private function entryFactoryFor(
        Actor $viewer,
        Inbox $inbox,
        Collection $messages,
        Collection $marks,
    ): ChatEntryFactory {
        $messageActorIds = $messages->pluck('actor_id')->all();
        $markActorIds = $marks->pluck('actor_id')->all();
        $allActorIds = [
            ...$messageActorIds,
            ...$markActorIds,
        ];
        $uniqueActorIds = array_unique($allActorIds);
        $actorIds = array_values($uniqueActorIds);
        $authors = $this->authorsOf($actorIds);
        $messagesById = $messages->keyBy('id')->all();
        $unreadIds = $this->messageIdsUnreadByOthers($inbox->id, $viewer);
        $uploadsByMessage = $this->inboxes->uploadsByMessageOf($inbox);
        $questionsById = $this->questionsOfMarks($marks);
        $reactionsByMessage = $this->inboxes->reactionsByMessageOf($inbox);

        $viewerId = $viewer->getKey();

        return new ChatEntryFactory(
            $authors,
            $viewerId,
            $messagesById,
            $unreadIds,
            $uploadsByMessage,
            $questionsById,
            $reactionsByMessage,
        );
    }

    /**
     * The tabs of the inboxes, each with its agent's mark and whether its newest mark says that agent works.
     *
     * @param  array<int, Inbox>  $inboxes
     * @param  array<string, ChatMark>  $newestMarks
     * @param  array<string, Agent>  $agentsByActorId
     * @return list<ChatTabData>
     */
    private function tabsOfInboxes(array $inboxes, array $newestMarks, array $agentsByActorId): array
    {
        $tabs = [];

        foreach ($inboxes as $inbox) {
            $agent = self::agentOf($inbox, $agentsByActorId);
            $mark = $agent->map($this->driverMarkOf(...));
            $newestMark = Option::fromArraysValue($newestMarks, $inbox->id);
            $isWorking = $newestMark->map(self::isWorkingMark(...))->getOrElse(false);
            $tabs[] = ChatTabData::ofInbox($inbox, $mark, $isWorking);
        }

        return $tabs;
    }

    /**
     * The author each actor shows as: an agent by its name and driver's mark, a user by their name.
     *
     * @param  list<string>  $actorIds
     * @return array<string, ChatAuthorData>
     */
    private function authorsOf(array $actorIds): array
    {
        $authors = [];

        foreach (User::query()->findMany($actorIds) as $user) {
            $authors[$user->getKey()] = ChatAuthorData::ofUser($user->name);
        }

        foreach ($this->agents->forActorIds($actorIds) as $agent) {
            $authors[$agent->actor_id] = ChatAuthorData::ofAgent($agent->name, $this->driverMarkOf($agent));
        }

        return $authors;
    }

    /**
     * How the agent's driver is shown.
     */
    private function driverMarkOf(Agent $agent): DriverMarkData
    {
        return $this->drivers->markOf($agent->driver);
    }

    /**
     * A new actor, the participant a new chat's agent is.
     */
    private function newParticipant(): Actor
    {
        $actorId = strtolower((string) Str::ulid());
        $created = $this->actors->create(new KeyedActor($actorId));

        return $this->actors->findOrFail($created->id);
    }

    /**
     * The agent of a new chat: named for the chat, on the account's chat driver, with the chosen model, effort and
     * project.
     */
    private static function agentDataOf(NewChatChoices $data, Account $account): CreateAgentData
    {
        $driver = $account->provider->agentDriver();
        $projectId = $data->projectId->getOrElse(Optional::create());

        return CreateAgentData::from([
            'driver' => $driver,
            'model' => $data->model,
            'accountId' => $account->id,
            'effort' => $data->effort,
            'projectId' => $projectId,
        ]);
    }

    /**
     * The first agent among the inbox's members; none for an inbox without one.
     *
     * @param  array<string, Agent>  $agentsByActorId
     * @return Option<Agent>
     */
    private static function agentOf(Inbox $inbox, array $agentsByActorId): Option
    {
        $memberIds = array_flip($inbox->memberActorIds());
        $memberAgents = array_intersect_key($agentsByActorId, $memberIds);

        $agents = array_values($memberAgents);

        return Option::fromArraysValue($agents, 0);
    }

    /**
     * Whether the mark says its agent is at work.
     */
    private static function isWorkingMark(ChatMark $mark): bool
    {
        return $mark->type->isWorking();
    }

    /**
     * The tools the runs answering the inbox asked to use, the newest first.
     *
     * @return list<DriverRunHookCallResource>
     */
    private function toolRequestsOf(string $inboxId): array
    {
        $runs = $this->runsOf($inboxId);
        $callsOfRuns = $runs->map(self::toolRequestsOfRun(...))->all();
        $calls = array_merge(...$callsOfRuns);

        return array_slice($calls, 0, self::ACTIVITY_LIMIT);
    }

    /**
     * The driver runs of the agents answering the inbox, the newest first.
     *
     * @return Collection<int, DriverRun>
     */
    private function runsOf(string $inboxId): Collection
    {
        $subject = self::INBOX_SUBJECT_PREFIX.$inboxId;

        return DriverRun::query()->withSubject($subject)->newestFirst()->limit(self::ACTIVITY_LIMIT)->get();
    }

    /**
     * The tools the run used, the newest first, each with its input and output.
     *
     * @return list<ChatActivityData>
     */
    private static function activitiesOfRun(DriverRun $run): array
    {
        $requests = $run->toolRequests(self::ACTIVITY_LIMIT);

        return self::activitiesOfRequests($run, $requests);
    }

    /**
     * The files the run's edit tools changed, the newest first.
     *
     * @return list<ChatFileEditData>
     */
    private static function fileEditsOfRun(DriverRun $run): array
    {
        $edits = [];

        foreach ($run->toolFinishes(self::ACTIVITY_LIMIT) as $finish) {
            $isEdit = $finish->toolType === ToolType::Write;

            if ($isEdit) {
                $edits = [...$edits, ...ChatFileEditData::ofFinishedCall($finish)];
            }
        }

        return array_values($edits);
    }

    /**
     * The tools of the type the run used, the newest first, each with its input and output.
     *
     * @return list<ChatActivityData>
     */
    private static function toolCallsOfRun(DriverRun $run, ToolType $type): array
    {
        $requests = $run->toolRequests(self::ACTIVITY_LIMIT);
        $typedRequests = [];

        foreach ($requests as $request) {
            $isOfType = $request->toolType === $type;

            if ($isOfType) {
                $typedRequests[] = $request;
            }
        }

        return self::activitiesOfRequests($run, $typedRequests);
    }

    /**
     * The activity lines of the run's tool requests, each paired with the call made when its tool finished.
     *
     * @param  list<DriverRunHookCallResource>  $requests
     * @return list<ChatActivityData>
     */
    private static function activitiesOfRequests(DriverRun $run, array $requests): array
    {
        $finishes = $run->toolFinishes(self::ACTIVITY_LIMIT);
        $identifiedFinishes = array_filter($finishes, self::hasToolCallId(...));
        $finishesById = array_column(array_map(self::pairWithToolCallId(...), $identifiedFinishes), 1, 0);
        $lines = [];

        foreach ($requests as $request) {
            $callId = self::toolCallIdOf($request);
            $finish = Option::fromArraysValue($finishesById, $callId);
            $lines[] = ChatActivityData::ofToolCall($request, $finish);
        }

        return $lines;
    }

    /**
     * The id of the tool call a hook call is about; empty when the program sent none.
     */
    private static function toolCallIdOf(DriverRunHookCallResource $call): string
    {
        return HookPayload::fromArray($call->payload)->toolCallId();
    }

    /**
     * Whether the program sent the id of the tool call the hook call is about.
     */
    private static function hasToolCallId(DriverRunHookCallResource $call): bool
    {
        return self::toolCallIdOf($call) !== '';
    }

    /**
     * The hook call beside the id of its tool call.
     *
     * @return array{0: string, 1: DriverRunHookCallResource}
     */
    private static function pairWithToolCallId(DriverRunHookCallResource $call): array
    {
        return [
            self::toolCallIdOf($call),
            $call,
        ];
    }

    /**
     * The tools the run asked to use, the newest first.
     *
     * @return list<DriverRunHookCallResource>
     */
    private static function toolRequestsOfRun(DriverRun $run): array
    {
        return $run->toolRequests(self::ACTIVITY_LIMIT);
    }

    /**
     * Compares two entries by time, then by id, the earlier first.
     */
    private static function earlierFirst(ChatEntryData $one, ChatEntryData $other): int
    {
        return [
            $one->at,
            $one->id,
        ] <=> [
            $other->at,
            $other->id,
        ];
    }

    /**
     * What the chat's agent is doing: the newest tool it asked for while it works, or that it is idle.
     */
    private function currentActivityOf(string $inboxId, bool $isWorking): string
    {
        $newest = Option::fromArraysValue($this->toolRequestsOf($inboxId), 0);
        $command = $newest->filter(static fn (): bool => $isWorking)->map(self::toolLabelOf(...));

        return $command->getOrElse(self::IDLE);
    }

    /**
     * The words of a tool request: its detail, such as the command it runs, or the tool's name.
     */
    private static function toolLabelOf(DriverRunHookCallResource $request): string
    {
        return $request->detail->getOrElse($request->toolName->get());
    }

    /**
     * The agent as the chat's menu shows it.
     */
    private function chatAgentOf(Agent $agent): ChatAgentData
    {
        $mark = $this->driverMarkOf($agent);
        $href = route('agents.show', $agent->id);

        $provider = AccountProvider::ofAgentDriver($agent->driver);
        $settings = $provider
            ->map(fn (AccountProvider $known): array => $this->settingsOf($agent, $known))
            ->getOrElse([]);

        return new ChatAgentData($agent->name, $mark, "{$mark->label} · {$agent->model}", $href, $settings);
    }

    /**
     * The settings of the agent its menu offers: the provider's models and efforts, the agent's own marked.
     *
     * @return list<ChatAgentSettingData>
     */
    private function settingsOf(Agent $agent, AccountProvider $provider): array
    {
        $currentEffort = $agent->effort->getOrElse('');
        $models = $provider->models();
        $efforts = $provider->efforts();

        return [
            ChatAgentSettingData::ofValues(self::MODEL_LABEL, $agent->id, 'model', $models, $agent->model),
            ChatAgentSettingData::ofValues(self::EFFORT_LABEL, $agent->id, 'effort', $efforts, $currentEffort),
        ];
    }

    /**
     * The subject a run works for.
     */
    private static function subjectOfRun(DriverRun $run): string
    {
        return $run->subject;
    }

    /**
     * The way to stop the chat's agent: its open run while it works; none while it is idle.
     *
     * @return Option<ChatStopData>
     */
    private function stopButtonOf(string $inboxId, bool $isWorking): Option
    {
        $subject = self::INBOX_SUBJECT_PREFIX.$inboxId;
        $run = DriverRun::query()->withSubject($subject)->open()->newestFirst()->option();
        $workingRun = $run->filter(static fn (): bool => $isWorking);

        return $workingRun->map(self::stopButtonOfRun(...));
    }

    /**
     * The way to stop the run.
     */
    private static function stopButtonOfRun(DriverRun $run): ChatStopData
    {
        return ChatStopData::ofRun($run->id);
    }

    /**
     * Whether the mark stands for a question an agent asked.
     */
    private static function isQuestionMark(ChatMark $mark): bool
    {
        return $mark->type === ChatMarkType::Question;
    }

    /**
     * What a mark is about, such as the question it stands for.
     */
    private static function subjectOfMark(ChatMark $mark): string
    {
        return $mark->subject;
    }

    /**
     * The questions the chat's question marks stand for, by their id.
     *
     * @param  Collection<int, ChatMark>  $marks
     * @return array<string, Question>
     */
    private function questionsOfMarks(Collection $marks): array
    {
        $questionMarks = $marks->filter(self::isQuestionMark(...))->all();
        $questionIds = array_map(self::subjectOfMark(...), $questionMarks);

        return $this->questions->byIds(array_values($questionIds));
    }

    /**
     * The chat's newest mark; none for a chat without marks.
     *
     * @return Option<ChatMark>
     */
    private function newestMarkOf(string $inboxId): Option
    {
        $newestMarks = ChatMark::query()->newestPerInbox([$inboxId])->get()->all();

        return Option::fromArraysValue($newestMarks, 0);
    }

    /**
     * Whether the mark says a turn was stopped.
     */
    private static function isStoppedMark(ChatMark $mark): bool
    {
        return $mark->type === ChatMarkType::Stopped;
    }
}
