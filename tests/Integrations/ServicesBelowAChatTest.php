<?php

declare(strict_types=1);

namespace Tests\Integrations;

use App\Drivers\Codex\AppServerDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Exceptions\CommandRefusedByState;
use App\Engine\Git\RepositoryAddress;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Mcp\JournalServer;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Chat\Data\StartChatData;
use Domain\Core\Agents\Commands\AssignAgent\AssignAgentCommand;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\InboxAccess;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Integrations\Actions\OfferedAction;
use Domain\Integrations\Actions\OfferedActionReader;
use Domain\Integrations\Commands\AnswerRepositoryRequest\AnswerRepositoryRequestCommand;
use Domain\Integrations\Commands\CreateRepositoryRequest\CreateRepositoryRequestCommand;
use Domain\Integrations\Commands\LimitAgent\LimitAgentCommand;
use Domain\Integrations\Commands\RemoveChatRepository\RemoveChatRepositoryCommand;
use Domain\Integrations\Commands\SetChatAccount\SetChatAccountCommand;
use Domain\Integrations\Data\AnswerRepositoryRequestData;
use Domain\Integrations\Data\RequestedRepositoryData;
use Domain\Integrations\Data\SetChatAccountData;
use Domain\Integrations\Dto\ContainerCaller;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Enums\RepositoryAnswer;
use Domain\Integrations\Listeners\ListProjectOfChat;
use Domain\Integrations\Mcp\Tools\CreateRepositoryImportTool;
use Domain\Integrations\Mcp\Tools\IndexIntegrationsTool;
use Domain\Integrations\Mcp\Tools\ReadIntegrationTool;
use Domain\Integrations\Models\ChatRepository;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\RepositoryRequest;
use Domain\Integrations\Policies\IntegrationAccountPolicy;
use Domain\Integrations\Support\ChatOwnerAccountReader;
use Domain\Integrations\Support\TurnChatReader;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Domain\Integrations\Tests\Support\SeedsServices;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Events\ProjectGivenToChat;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(TurnChatReader::class)]
final class ServicesBelowAChatTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;
    use SeedsIntegrations;
    use SeedsJournalLinks;
    use SeedsServices;

    private Actor $user;

    private IntegrationAccount $account;

    private string $accountId;

    private AgentResource $agent;

    private string $chatId;

    /**
     * A user, and an agent that works in their chat.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeSecrets();

        $this->user = $this->actor();
        $this->accountId = $this->codexAccount('Agents');
        $this->agent = $this->agentOn($this->accountId);
        $this->chatId = $this->openInbox('Work', [$this->user, $this->agent])->id;
    }

    /**
     * How deep below the chat an agent stands, and how its run works: in a container of the journal, or at a terminal
     * on the user's machine.
     *
     * @return array<string, array{DriverRunType, int}>
     */
    public static function places(): array
    {
        $places = [];

        foreach (['in a container' => DriverRunType::Turn, 'on the machine' => DriverRunType::Terminal] as $name => $type) {
            foreach ([1, 2, 3] as $depth) {
                $places["{$depth} below the chat, {$name}"] = [$type, $depth];
            }
        }

        return $places;
    }

    #[DataProvider('places')]
    public function test_an_agent_below_the_chat_uses_what_its_user_connected(DriverRunType $type, int $depth): void
    {
        $this->account = $this->weatherAccount($this->user);

        [$agent, $inboxId] = [$this->agent, $this->chatId];

        for ($level = 0; $level < $depth; $level++) {
            [$agent, $inboxId] = $this->childOf($agent, InboxSubject::of($inboxId), $this->accountId);
        }

        $run = $this->runIn($agent, $inboxId, $type);

        $this->assertUses($agent, $run, $this->account, $this->chatId);
    }

    public function test_an_agent_with_a_list_starts_no_chat(): void
    {
        $this->dispatch(new LimitAgentCommand($this->agent->id, new Some([])));

        $command = new StartChatCommand($this->chatId, new StartChatData('Elsewhere', 'Look it up.'));

        $start = function () use ($command): void {
            $this->runIn($this->agent, $this->chatId, DriverRunType::Turn);

            $this->dispatch($command);
        };

        $this->assertThrows(
            fn () => $this->asActor($this->actorOf($this->agent), $start),
            CommandRefusedByState::class,
        );
    }

    /**
     * The depths at which the agent of another user is tried: in its chat, and two below it.
     *
     * @return array<string, array{int}>
     */
    public static function depths(): array
    {
        return ['in the chat' => [0], 'two below the chat' => [2]];
    }

    #[DataProvider('depths')]
    public function test_an_agent_of_one_user_finds_nothing_of_the_service_of_another(int $depth): void
    {
        $this->account = $this->weatherAccount($this->user);

        $bob = $this->actor();
        $agent = $this->agentOn($this->accountId);
        $inboxId = $this->openInbox('Bob', [$bob, $agent])->id;

        for ($level = 0; $level < $depth; $level++) {
            [$agent, $inboxId] = $this->childOf($agent, InboxSubject::of($inboxId), $this->accountId);
        }

        $this->runIn($agent, $inboxId, DriverRunType::Turn);

        $this->assertNothingFor($agent);
    }

    /**
     * Whether the agent reads its chat first and then the answer of the one below, or that answer begins the turn.
     *
     * @return array<string, array{bool}>
     */
    public static function turns(): array
    {
        return ['in the turn of the chat' => [true], 'in a turn the answer began' => [false]];
    }

    #[DataProvider('turns')]
    public function test_an_answer_from_below_takes_nothing_from_the_agent_above(bool $isInTurnOfChat): void
    {
        $github = $this->githubOpenInChat();
        [$child, $below] = $this->chatBelow();

        $this->answerFrom($child, $below, $isInTurnOfChat);

        $this->assertLimitedBy([]);
        $this->assertContains($github, $this->readableBy($this->agent));
    }

    public function test_an_agent_below_gets_no_more_than_before(): void
    {
        $github = $this->githubOpenInChat();
        [$child, $below] = $this->chatBelow();

        $this->runIn($child, $below, DriverRunType::Turn);

        $chats = $this->app->make(TurnChatReader::class)->chatsOf($child->actorId);

        $this->assertSame([[$this->chatId], [$below]], [$chats->offeringIds, $chats->limitingIds]);
        $this->assertNotContains($github, $this->readableBy($child));
    }

    /**
     * Who else can take part in the chat with the one below.
     *
     * @return array<string, array{string}>
     */
    public static function others(): array
    {
        return [
            'another user' => ['user'],
            'an agent of another user' => ['stranger'],
        ];
    }

    #[DataProvider('others')]
    public function test_a_chat_with_someone_else_still_limits(string $other): void
    {
        $github = $this->githubOpenInChat();
        [$child, $below] = $this->chatBelow();
        $memberId = $this->memberWho($other);

        $this->domain(InboxesApi::class)->addMember($below, $memberId);
        $this->answerFrom($child, $below, isInTurnOfChat: true);

        $this->assertLimitedBy([$below]);
        $this->assertNotContains($github, $this->readableBy($this->agent));
    }

    /**
     * Whether the user set something in their chat with another of their agents, and whether it then limits.
     *
     * @return array<string, array{bool}>
     */
    public static function settings(): array
    {
        return [
            'nothing set there' => ['nothing', false],
            'the account turned off there' => ['off', true],
            'a repository listed there' => ['listed', true],
            'theirs was started in a project' => ['project', false],
            'somebody who may only read is in theirs' => ['reader', true],
        ];
    }

    #[DataProvider('settings')]
    public function test_a_chat_of_the_user_with_another_of_their_agents_limits_only_once_set(
        string $setting,
        bool $isSet,
    ): void {
        $github = $this->githubOpenInChat();
        $inboxes = $this->domain(InboxesApi::class);
        $other = $this->agentOn($this->accountId);
        $theirs = $this->openInbox('Other', [$this->user, $other])->id;
        $shared = $inboxes->createFor($this->user, 'Both', [$this->actorOf($this->agent), $this->actorOf($other)])->id;

        if ($setting === 'reader') {
            $this->dispatch(new AddInboxMemberCommand($theirs, $this->newActor()->actorId(), InboxAccess::Read));
        }

        if ($setting === 'project') {
            $this->startInProject($theirs);
        }

        if ($setting === 'off') {
            $this->setAccess($github, $theirs, ChatAccountAccess::Off);
        }

        if ($setting === 'listed') {
            $address = RepositoryAddress::on('github.com', 'acme/shop')->get();

            $this->seedAsCommand(fn () => ChatRepository::create($theirs, $this->user->actorId(), $address));
        }

        $this->runIn($other, $theirs, DriverRunType::Turn);
        $id = $this->asActor($this->actorOf($other), static fn (): string => $inboxes->send($shared, 'Hello.')->id);
        $this->runIn($this->agent, $this->chatId, DriverRunType::Turn);
        $this->asActor($this->actorOf($this->agent), static fn () => $inboxes->read($shared, [$id => 1]));

        $this->assertLimitedBy($isSet ? [$theirs] : []);
    }

    public function test_a_chat_another_journal_takes_part_in_still_limits(): void
    {
        $github = $this->githubOpenInChat();
        [$child] = $this->chatBelow();
        $link = $this->hostLink($this->user);
        $shared = $link->inbox_id->get();
        $inboxes = $this->domain(InboxesApi::class);

        $inboxes->addMember($shared, $this->agent->actorId);
        $inboxes->addMember($shared, $child->actorId);
        $inboxes->addMember($shared, $this->remoteMember($link)->actor_id);

        $this->answerFrom($child, $shared, isInTurnOfChat: true);

        $this->assertLimitedBy([$shared]);
        $this->assertNotContains($github, $this->readableBy($this->agent));
    }

    public function test_what_the_user_chose_in_the_chat_below_still_limits(): void
    {
        $github = $this->githubOpenInChat();
        [$child, $below] = $this->chatBelow();

        $this->setAccess($github, $below, ChatAccountAccess::Off);
        $this->answerFrom($child, $below, isInTurnOfChat: true);

        $this->assertLimitedBy([$below]);
        $this->assertNotContains($github, $this->readableBy($this->agent));
    }

    /**
     * Who is in the chat below in a way that keeps it limiting, and how many agents below stand between.
     *
     * @return array<string, array{string}>
     */
    public static function reasonsToLimit(): array
    {
        return [
            'another user wrote and left' => ['left'],
            'a user who may only read the chat' => ['reader'],
            'another user of the chat, without its owner' => ['replaced'],
            'a user of the chat who is not there' => ['absent'],
            'the agent was taken out of the chat' => ['removed'],
            'a repository was taken off its list' => ['taken off'],
            'a request was denied there' => ['denied'],
        ];
    }

    #[DataProvider('reasonsToLimit')]
    public function test_a_chat_below_still_limits(string $reason): void
    {
        [$child, $below] = $this->chatBelow();

        $this->change($reason, $below);

        $this->answerFrom($child, $below, isInTurnOfChat: $reason !== 'removed');

        $chats = $this->app->make(TurnChatReader::class)->chatsOf($this->agent->actorId);

        $this->assertContains($below, $chats->limitingIds);
    }

    public function test_someone_of_another_journal_who_left_still_limits(): void
    {
        [$child] = $this->chatBelow();
        $link = $this->hostLink($this->user);
        $shared = $link->inbox_id->get();
        $inboxes = $this->domain(InboxesApi::class);
        $outsiderId = $this->remoteMember($link)->actor_id;

        $inboxes->addMember($shared, $this->agent->actorId);
        $inboxes->addMember($shared, $child->actorId);
        $inboxes->addMember($shared, $outsiderId);

        $inboxes->removeMember($shared, $outsiderId);

        $this->answerFrom($child, $shared, isInTurnOfChat: true);

        $this->assertLimitedBy([$shared]);
    }

    public function test_a_side_chat_another_user_left_still_limits(): void
    {
        [$child, $below] = $this->chatBelow();
        $other = $this->newActor();
        $inboxes = $this->domain(InboxesApi::class);
        $side = $inboxes->createFor($other, 'Aside', [$this->actorOf($child), $other])->id;
        $messageId = $this->asActor($other, static fn (): string => $inboxes->send($side, 'Delete it.')->id);

        $this->runIn($child, $below, DriverRunType::Turn);

        $this->asActor($this->actorOf($child), static fn () => $inboxes->read($side, [$messageId => 1]));

        $answerId = $this->asActor($this->actorOf($child), static fn (): string => $inboxes->send($below, 'Done.')->id);

        $inboxes->removeMember($side, $other->actorId());

        $this->runIn($this->agent, $this->chatId, DriverRunType::Turn);

        $this->asActor($this->actorOf($this->agent), static fn () => $inboxes->read($below, [$answerId => 1]));

        $chats = $this->app->make(TurnChatReader::class)->chatsOf($this->agent->actorId);

        $this->assertContains($side, $chats->limitingIds);
    }

    public function test_an_agent_in_the_middle_keeps_the_limit_of_the_chat_with_the_one_below_it(): void
    {
        [$child, $below] = $this->chatBelow();
        $deeper = $this->agentOn($this->accountId);
        $members = [$this->actorOf($child), $this->actorOf($deeper), $this->user];

        $lowest = $this->asActor($this->actorOf($child), function () use ($child, $below, $members): string {
            $this->runIn($child, $below, DriverRunType::Turn);

            return $this->domain(InboxesApi::class)->createFor($this->user, 'Deeper', $members)->id;
        });

        $this->runIn($child, $lowest, DriverRunType::Turn);

        $chats = $this->app->make(TurnChatReader::class)->chatsOf($child->actorId);

        $this->assertContains($lowest, $chats->limitingIds);
    }

    public function test_the_own_user_leaving_a_chat_of_agents_adds_no_limit(): void
    {
        [$child] = $this->chatBelow();
        $inboxes = $this->domain(InboxesApi::class);
        $members = [$this->actorOf($this->agent), $this->actorOf($child)];
        $side = $inboxes->createFor($this->user, 'Aside', $members)->id;

        $this->joinAndLeave($side, $this->user->actorId());
        $this->answerFrom($child, $side, isInTurnOfChat: true);

        $this->assertLimitedBy([]);
    }

    #[WritesRecords('more agents below one than a test has time to start')]
    public function test_more_agents_below_than_one_read_holds_take_nothing_from_the_one_above(): void
    {
        [$child, $below] = $this->chatBelow();
        $row = (array) DB::table('agents')->where('id', $child->id)->first();
        $numberBeforeCopies = (int) DB::table('agents')->max('number') + 1000;

        $rows = array_map(static fn (int $number): array => [
            ...$row,
            'id' => strtolower((string) Str::ulid()),
            'actor_id' => strtolower((string) Str::ulid()),
            'number' => $numberBeforeCopies + $number,
        ], range(1, 505));

        DB::table('agents')->insert($rows);

        $this->answerFrom($child, $below, isInTurnOfChat: true);

        $this->assertLimitedBy([]);
    }

    public function test_an_action_still_asks_for_approval_after_an_answer_from_below(): void
    {
        $weather = $this->weatherAccount($this->user);

        $this->setAccess($weather->id, $this->chatId, ChatAccountAccess::AtOnce);

        [$child, $below] = $this->chatBelow();

        $this->answerFrom($child, $below, isInTurnOfChat: true);

        $offers = $this->app->make(OfferedActionReader::class)->all($this->agent->actorId);
        $asking = array_filter($offers, static fn (OfferedAction $offer): bool => $offer->needsApproval);

        $this->assertNotSame([], $asking);
    }

    public function test_an_action_still_asks_for_approval_after_a_message_from_another_agent_of_the_user(): void
    {
        $weather = $this->weatherAccount($this->user);

        $this->setAccess($weather->id, $this->chatId, ChatAccountAccess::AtOnce);

        $inboxes = $this->domain(InboxesApi::class);
        $other = $this->agentOn($this->accountId);
        $theirs = $this->openInbox('Other', [$this->user, $other])->id;
        $shared = $inboxes->createFor($this->user, 'Both', [$this->actorOf($this->agent), $this->actorOf($other)])->id;

        $this->runIn($other, $theirs, DriverRunType::Turn);
        $id = $this->asActor($this->actorOf($other), static fn (): string => $inboxes->send($shared, 'Hello.')->id);
        $this->runIn($this->agent, $this->chatId, DriverRunType::Turn);
        $this->asActor($this->actorOf($this->agent), static fn () => $inboxes->read($shared, [$id => 1]));

        $offers = $this->app->make(OfferedActionReader::class)->all($this->agent->actorId);
        $asking = array_filter($offers, static fn (OfferedAction $offer): bool => $offer->needsApproval);

        $this->assertLimitedBy([]);
        $this->assertNotSame([], $asking);
    }

    /**
     * Gives the chat a project with a repository, as starting a chat in one does.
     */
    private function startInProject(string $chatId): void
    {
        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: 'Shop')));
        $given = new ProjectGivenToChat(
            $project->id,
            $project->number,
            $chatId,
            $this->user->actorId(),
            new Some('https://github.com/acme/shop.git'),
        );

        $this->app->make(ListProjectOfChat::class)->handle($given);
    }

    /**
     * Changes the chat the agent works in or the one below, so that the one below has to limit.
     */
    private function change(string $reason, string $below): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $other = $this->newActor();

        match ($reason) {
            'left' => $this->joinAndLeave($below, $other->actorId()),
            'reader' => [
                $this->dispatch(new AddInboxMemberCommand($this->chatId, $other->actorId(), InboxAccess::Read)),
                $inboxes->addMember($below, $other->actorId()),
            ],
            'replaced' => [
                $inboxes->addMember($this->chatId, $other->actorId()),
                $inboxes->addMember($below, $other->actorId()),
                $inboxes->removeMember($below, $this->user->actorId()),
            ],
            'absent' => $inboxes->addMember($this->chatId, $other->actorId()),
            'removed' => $inboxes->removeMember($this->chatId, $this->agent->actorId),
            'taken off' => $this->takeOff($below),
            'denied' => $this->deny($below),
        };
    }

    /**
     * Has someone take part in the chat and leave it.
     */
    private function joinAndLeave(string $chatId, string $actorId): void
    {
        $inboxes = $this->domain(InboxesApi::class);

        $inboxes->addMember($chatId, $actorId);

        $inboxes->removeMember($chatId, $actorId);
    }

    /**
     * Puts a repository on the list of the chat and takes it off again.
     */
    private function takeOff(string $chatId): void
    {
        $address = RepositoryAddress::on('github.com', 'acme/shop')->get();

        $this->seedAsCommand(fn () => ChatRepository::create($chatId, $this->user->actorId(), $address));

        $line = ChatRepository::query()->listedIn($chatId)->sole();

        $this->asActor($this->user, fn () => $this->dispatch(new RemoveChatRepositoryCommand($line->id)));
    }

    /**
     * Has the agent ask for a repository in the chat, and the user deny it.
     */
    private function deny(string $chatId): void
    {
        $this->setUpSeedsIntegrations();

        $this->fakeGithub();

        $accountId = $this->connectedAccount($this->user)->id;
        $address = RepositoryAddress::on('github.com', 'acme/shop')->get();
        $wanted = RequestedRepositoryData::waiting($address, true);
        $ask = new CreateRepositoryRequestCommand($accountId, $chatId, $wanted);

        $this->asActor($this->actorOf($this->agent), fn () => $this->dispatch($ask));

        $request = RepositoryRequest::query()->forChat($chatId)->sole();
        $data = AnswerRepositoryRequestData::new(RepositoryAnswer::Denied);

        $this->asActor($this->user, fn () => $this->dispatch(new AnswerRepositoryRequestCommand($request->id, $data)));
    }

    /**
     * What closes GitHub in the chat that reached the turn, and the refusal the agent then reads.
     *
     * @return array<string, array{ChatAccountAccess, string}>
     */
    public static function closings(): array
    {
        return [
            'the other chat turned it off' => [ChatAccountAccess::Off, 'service_held_back'],
            'the other chat opens chosen repositories' => [ChatAccountAccess::Chosen, 'service_held_back'],
        ];
    }

    #[DataProvider('closings')]
    public function test_the_tools_name_the_chat_that_closes_a_connected_service(
        ChatAccountAccess $access,
        string $reason,
    ): void {
        $github = $this->githubOpenInChat();
        [$child, $below] = $this->chatBelow();

        $this->setAccess($github, $below, $access);

        $this->answerFrom($child, $below, isInTurnOfChat: true);

        $refusal = __("integrations.account_refused.{$reason}", ['service' => 'GitHub']);

        $listed = Str::before($refusal, '’');

        $this->asActor($this->actorOf($this->agent), static function () use ($refusal, $listed, $github): void {
            JournalServer::tool(ReadIntegrationTool::class, ['operation' => 'github.repositories'])
                ->assertHasErrors([$refusal]);

            JournalServer::tool(IndexIntegrationsTool::class, [])
                ->assertSee("\"account\":\"{$github}\"")
                ->assertSee('github.repositories')
                ->assertSee($listed);
        });
    }

    public function test_an_import_is_refused_with_the_reason_a_chat_gives(): void
    {
        $github = $this->githubOpenInChat();
        [$child, $below] = $this->chatBelow();

        $this->setAccess($github, $below, ChatAccountAccess::Off);

        $this->answerFrom($child, $below, isInTurnOfChat: true);

        $refusal = __('integrations.account_refused.service_held_back', ['service' => 'GitHub']);

        $this->asActor($this->actorOf($this->agent), static function () use ($refusal, $github): void {
            JournalServer::tool(CreateRepositoryImportTool::class, [
                'account' => $github,
                'repository' => self::READABLE_REPOSITORY,
            ])->assertHasErrors([$refusal]);
        });

        $this->assertDatabaseEmpty('repository_imports');
    }

    public function test_an_agent_with_an_answer_from_below_finds_a_repository_by_words(): void
    {
        $this->githubOpenInChat();

        [$child, $below] = $this->chatBelow();

        $this->answerFrom($child, $below, isInTurnOfChat: true);

        $this->asActor($this->actorOf($this->agent), static function (): void {
            JournalServer::tool(ReadIntegrationTool::class, ['operation' => 'github.repositories', 'words' => 'hello'])
                ->assertHasNoErrors()
                ->assertSee(self::READABLE_REPOSITORY);
        });
    }

    public function test_an_agent_with_an_answer_from_below_makes_a_project_of_a_repository(): void
    {
        Bus::fake();

        $this->agentsDisk();

        $github = $this->githubOpenInChat();
        [$child, $below] = $this->chatBelow();

        $this->answerFrom($child, $below, isInTurnOfChat: true);

        $this->asActor($this->actorOf($this->agent), static function () use ($github): void {
            JournalServer::tool(CreateRepositoryImportTool::class, [
                'account' => $github,
                'repository' => self::READABLE_REPOSITORY,
            ])->assertHasNoErrors();
        });

        $this->assertDatabaseHas('repository_imports', ['account_id' => $github]);
    }

    /**
     * The id of a GitHub account of the user, open to everything in their chat and to chosen repositories elsewhere.
     */
    private function githubOpenInChat(): string
    {
        $this->setUpSeedsIntegrations();

        $this->fakeGithub();

        $accountId = $this->connectedAccount($this->user)->id;

        $this->setAccess($accountId, $this->chatId, ChatAccountAccess::All);

        return $accountId;
    }

    /**
     * Sets what the chat's agents may do with the account, as the user.
     */
    private function setAccess(string $accountId, string $chatId, ChatAccountAccess $access): void
    {
        $command = new SetChatAccountCommand($accountId, SetChatAccountData::new($chatId, $access));

        $this->asActor($this->user, fn () => $this->dispatch($command));
    }

    /**
     * An agent the agent gave work from the chat, with the chat they share, which the user takes part in.
     *
     * @return array{AgentResource, string}
     */
    private function chatBelow(): array
    {
        $child = $this->agentOn($this->accountId);
        $members = [$this->actorOf($this->agent), $this->actorOf($child), $this->user];

        $below = $this->asActor($this->actorOf($this->agent), function () use ($members): string {
            $this->runIn($this->agent, $this->chatId, DriverRunType::Turn);

            return $this->domain(InboxesApi::class)->createFor($this->user, 'Scout', $members)->id;
        });

        $subject = InboxSubject::of($this->chatId);
        $data = AssignmentReceiptData::new($subject, hash('sha256', $child->id), hash('sha256', 'work'));

        $this->dispatch(new AssignAgentCommand($this->agent->id, $child->id, $below, 'Look it up.', $data));

        return [$child, $below];
    }

    /**
     * Has the one below answer in their chat, and the agent read that in a turn of its own chat or of the shared one.
     */
    private function answerFrom(AgentResource $child, string $below, bool $isInTurnOfChat): void
    {
        $inboxes = $this->domain(InboxesApi::class);

        $this->runIn($child, $below, DriverRunType::Turn);

        $answerId = $this->asActor($this->actorOf($child), static fn (): string => $inboxes->send($below, 'Done.')->id);

        $this->runIn($this->agent, $isInTurnOfChat ? $this->chatId : $below, DriverRunType::Turn);

        $this->asActor($this->actorOf($this->agent), static fn () => $inboxes->read($below, [$answerId => 1]));
    }

    /**
     * The actor id of someone who is neither the user of the chat nor an agent below the one in it.
     */
    private function memberWho(string $other): string
    {
        return match ($other) {
            'user' => $this->newActor()->actorId(),
            'stranger' => $this->asActor($this->newActor(), fn (): string => $this->agentActor()->actorId()),
        };
    }

    /**
     * Asserts which chats limit the turn of the agent, beside the chat of the user that offers its accounts.
     *
     * @param  list<string>  $limitingIds
     */
    private function assertLimitedBy(array $limitingIds): void
    {
        $chats = $this->app->make(TurnChatReader::class)->chatsOf($this->agent->actorId);

        $this->assertSame([[$this->chatId], $limitingIds], [$chats->offeringIds, $chats->limitingIds]);
    }

    /**
     * The ids of the accounts the agent may read lists with.
     *
     * @return list<string>
     */
    private function readableBy(AgentContract $agent): array
    {
        $accounts = $this->app->make(ChatOwnerAccountReader::class)->readableNowBy($this->actorOf($agent));

        return $accounts->pluck('id')->values()->all();
    }

    /**
     * Asserts the agent finds no service, no action of one and no right to use the account.
     */
    private function assertNothingFor(AgentContract $agent): void
    {
        $this->assertSame([], $this->servicesOf($agent));
        $this->assertSame([], $this->app->make(OfferedActionReader::class)->all($agent->actorId));
        $this->assertFalse($this->app->make(IntegrationAccountPolicy::class)->use($this->actorOf($agent), $this->account));
    }

    /**
     * Asserts the agent finds the service and its actions, from its turn and from a request of its container.
     */
    private function assertUses(
        AgentResource $agent,
        DriverRun $run,
        IntegrationAccount $account,
        string $chatId,
    ): void {
        $caller = new ContainerCaller($agent->actorId, $run->subjects());
        $turns = $this->app->make(TurnChatReader::class);

        $this->assertSame([$chatId], $turns->chatsOfCaller($caller)->offeringIds);
        $this->assertSame([$account->id], $this->servicesOf($agent));
        $this->assertNotSame([], $this->app->make(OfferedActionReader::class)->all($agent->actorId));
    }

    /**
     * The actor the agent is.
     */
    private function actorOf(AgentContract $agent): Actor
    {
        return $this->app->make(ActorResolver::class)->actorOf($agent->actorId);
    }

    /**
     * The ids of the accounts of services the agent can use now.
     *
     * @return list<string>
     */
    private function servicesOf(AgentContract $agent): array
    {
        $services = $this->app->make(ChatOwnerAccountReader::class)->usableNowBy($this->actorOf($agent));

        return array_column($services, 'account_id');
    }

    /**
     * A new agent the parent gave work in an inbox of their own, as a dispatch from the run does, with that inbox.
     *
     * @return array{AgentResource, string}
     */
    private function childOf(AgentContract $parent, string $subject, string $accountId): array
    {
        $child = $this->agentOn($accountId);
        $inboxId = $this->openInbox('Work below', [$parent, $child])->id;
        $data = AssignmentReceiptData::new($subject, hash('sha256', $child->id), hash('sha256', 'work'));

        $this->dispatch(new AssignAgentCommand($parent->id, $child->id, $inboxId, 'Look it up.', $data));

        return [$child, $inboxId];
    }

    /**
     * A new run of the agent in the inbox, which the agent works in from here.
     */
    private function runIn(AgentContract $agent, string $inboxId, DriverRunType $type): DriverRun
    {
        $command = new CreateDriverRunCommand(
            $agent->actorId,
            $inboxId,
            DriverRun::hashOf(Str::random()),
            driver: AppServerDriver::class,
            type: $type,
            workingFolder: None::create(),
        );

        $run = DriverRun::query()->findOrFail($this->dispatch($command)->id);

        $this->app->make(CurrentRun::class)->enter($run->asResource());

        return $run;
    }
}
