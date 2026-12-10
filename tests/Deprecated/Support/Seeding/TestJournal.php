<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Seeding;

use App\Deprecated\Access\AccessConfiguration;
use App\Deprecated\Access\Models\User;
use App\Deprecated\Accounts\Enums\SignInMethod;
use App\Deprecated\Accounts\Models\Account;
use App\Deprecated\Actors\ActorReference;
use App\Agents\Commands\DispatchSubagent\DispatchSubagentCommand;
use App\Agents\Commands\RecordHeartbeat\RecordHeartbeatCommand;
use App\Agents\Dtos\AgentDispatch;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Deprecated\Bus\Command;
use App\Deprecated\Domains\DomainRegistry;
use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Drivers\DriverService;
use App\Deprecated\Http\Handover\OneTimeCode;
use App\Inboxes\Commands\InstallInboxes\InstallInboxesCommand;
use App\Inboxes\Dtos\InboxMemberGroup;
use App\Inboxes\Models\Inbox;
use App\Deprecated\Installation\Contracts\AppContext;
use App\Messages\Models\Message;
use App\Deprecated\Projects\Commands\ConfirmProjectExportAttempt\ConfirmProjectExportAttemptCommand;
use App\Deprecated\Projects\Commands\IssueProjectExportAttempt\IssueProjectExportAttemptCommand;
use App\Deprecated\Projects\Commands\RecordProjectExportPath\RecordProjectExportPathCommand;
use App\Deprecated\Projects\CurrentProject;
use App\Deprecated\Projects\Dtos\ProjectSelection;
use App\Deprecated\Projects\Models\HostMachineFolder;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Projects\Models\ProjectFolder;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Resolvers\Inboxes\InboxResolver;
use App\Deprecated\Sessions\Commands\OpenSession\OpenSessionCommand;
use App\Deprecated\Sessions\Commands\ReplaceSessionToken\ReplaceSessionTokenCommand;
use App\Deprecated\Sessions\Dtos\SessionOptions;
use App\Deprecated\Sessions\Models\SessionToken;
use App\Deprecated\Setups\Commands\ChooseSetupAction\ChooseSetupActionCommand;
use App\Deprecated\Setups\Commands\ConfirmSetupFolder\ConfirmSetupFolderCommand;
use App\Deprecated\Setups\Commands\DismissSetup\DismissSetupCommand;
use App\Deprecated\Setups\Commands\EnterSetups\EnterSetupsCommand;
use App\Deprecated\Setups\Commands\IssueSetupCommandLine\IssueSetupCommandLineCommand;
use App\Deprecated\Setups\Models\SetupRun;
use App\Deprecated\Setups\WelcomeSetup;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;
use App\Deprecated\Support\Time\Contracts\ServerClock;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\DatabaseManager;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Str;
use PhpOption\Option;
use Tests\Fixtures\Agents\TestStart;
use Tests\Fixtures\Profiles\ArrangesProfiles;
use Tests\Deprecated\Support\Agents\TestAgent;
use Tests\Deprecated\Support\Assertions\Assert;
use Tests\Deprecated\Support\Assertions\Facts\JournalFact;
use Tests\Deprecated\Support\FakeServerClock;
use Tests\Deprecated\Support\Seeding\Exceptions\FixtureRefused;
use Tests\Deprecated\Support\Storage\TestStorage;
use Tests\Deprecated\Support\TestProjectFactory;
use Tests\Deprecated\Support\Seeding\ArrangesProcessRuns;
use Tests\Deprecated\Support\Seeding\ArrangesSettings;
use Tests\Deprecated\Support\Seeding\ArrangesShares;
use Tests\Deprecated\Support\Seeding\ArrangesSkills;
use Tests\Deprecated\Support\Seeding\AssertsLinks;
use Tests\Deprecated\Support\Seeding\AssertsMessages;
use Tests\Deprecated\Support\Seeding\AssertsReceipts;
use Tests\Deprecated\Support\Seeding\AssertsResults;
use Tests\Deprecated\Support\Seeding\ObservesEvents;
use Tests\Deprecated\Support\Seeding\PushesStates;
use Tests\Deprecated\Support\Seeding\RecordsCommands;
use Tests\Deprecated\Support\Seeding\RunsCommands;
use Tests\Deprecated\Support\Seeding\SendsRequests;
use Tests\Deprecated\Support\Seeding\StartsScenarios;
use Tests\Deprecated\Support\Seeding\FixtureRequest;
use Tests\Deprecated\Support\Seeding\FixtureInboxBuilder;
use Tests\Deprecated\Support\Seeding\FixtureRegistry;
use Tests\Deprecated\Support\Seeding\NoProject;
use Tests\Deprecated\Support\Seeding\StartedSession;

/**
 * The start position of a test, written as the journal it needs: its owner, other users and agents, each with the
 * default inbox the journal gives it, and who acts; each call makes its rows at once, and run() sends a command as
 * the actor set for it, under a request key of its own.
 */
final class TestJournal
{
    use ArrangesProcessRuns;
    use ArrangesProfiles;
    use ArrangesSettings;
    use ArrangesShares;
    use ArrangesSkills;
    use AssertsLinks;
    use AssertsMessages;
    use AssertsReceipts;
    use AssertsResults;
    use ObservesEvents;
    use PushesStates;
    use RecordsCommands;
    use RunsCommands;
    use SendsRequests;
    use StartsScenarios;

    private const string OWNER = 'The journal';

    /**
     * The driver a start runs on when the test names none.
     */
    private const string TEST_DRIVER = 'claude';

    /**
     * @var array<string, Inbox>
     */
    private array $sharedInboxes = [];

    /**
     * @var array<string, User>
     */
    private array $users = [];

    /**
     * @var array<string, Agent>
     */
    private array $agents = [];

    /**
     * @var array<string, StartedSession> each start of an agent, by the name the test gave it
     */
    private array $starts = [];

    /**
     * @var array<string, Account> the test account of each driver a start used, by its key
     */
    private array $testAccounts = [];

    private bool $hasBuiltInProfiles = false;

    /**
     * @var array<string, Account> each account the test added, by its label
     */
    private array $accounts = [];

    /**
     * @var array<string, TestAgent> each agent's scope, kept so what it did carries on
     */
    private array $agentScopes = [];

    /**
     * @var array<string, list<string>> the names of each agent's starts, in the order they were made
     */
    private array $startNames = [];

    /**
     * @var array<string, string> the name of the agent of each start
     */
    private array $startAgents = [];

    /**
     * @var array<string, Project>
     */
    private array $projects = [];

    private User|null $owner = null;

    /**
     * @var array<string, true> the names of the users the owner admitted to the inboxes
     */
    private array $members = [];

    private readonly FixtureRequest $requests;

    private bool $hasMockOwner = false;

    private readonly FixtureInboxBuilder $inboxes;

    private readonly FixtureRegistry $registry;

    private FakeServerClock|null $serverClock = null;

    /**
     * @var array<string, Inbox> the inboxes a test kept under a name of its own
     */
    private array $remembered = [];

    public function __construct(private readonly Application $app, private readonly TestCase $test)
    {
        $this->requests = new FixtureRequest($app);
        $this->inboxes = new FixtureInboxBuilder($app, $this->requests);
        $this->registry = new FixtureRegistry($app->make(DomainRegistry::class));
    }

    /**
     * The journal's owner, a real user whose access settings the journal holds, acting from here on.
     */
    public function owner(string $name = 'Owner'): self
    {
        if ($this->owner !== null) {
            throw FixtureRefused::secondOwner();
        }

        $this->owner = $this->makeUser($name);
        $this->app->make('config')->set('journal.access.owner_email', $this->owner->email);

        return $this->actAs($this->owner->name);
    }

    /**
     * The agent of this name, handed to the scope to keep its start choice, retire or reach its session; the same agent
     * scope carries on from one call to the next.
     *
     * @param  Closure(TestAgent): mixed  $scope
     */
    public function withAgent(string $name, Closure $scope): self
    {
        $this->agentCalled($name);
        $scope($this->agentScopes[$name] ??= new TestAgent($this, $name));

        return $this;
    }

    /**
     * The scope asserts the journal's facts, as Inertia's assertInertia asserts a page: its agents by their names and
     * its accounts; a fact it does not touch passes.
     *
     * @param  Closure(Assert): mixed  $scope
     */
    public function assertJournal(Closure $scope): self
    {
        $scope(Assert::root(new JournalFact($this->agents)));

        return $this;
    }

    /**
     * How many queries the database ran while the callable ran.
     */
    public function queriesDuring(callable $during): int
    {
        $queries = 0;
        $this->app->make(DatabaseManager::class)->listen(function () use (&$queries): void {
            $queries++;
        });
        $counted = $queries;
        $during();

        return $queries - $counted;
    }

    /**
     * The application's own service of the type, for a fixture that reads through one.
     *
     * @template TService of object
     *
     * @param  class-string<TService>  $type
     * @return TService
     */
    public function service(string $type): object
    {
        return $this->app->make($type);
    }

    /**
     * The fixture builder a booted domain registered for the class, made once per test.
     *
     * @template TFixtures of object
     *
     * @param  class-string<TFixtures>  $fixtures
     * @return TFixtures
     */
    public function fixtures(string $fixtures): object
    {
        return $this->registry->fixtures($fixtures, $this);
    }

    /**
     * The fixture builder of the class, handed to the scope; its entities are reached in scopes of their own.
     *
     * @template TFixtures of object
     *
     * @param  class-string<TFixtures>  $fixtures
     * @param  Closure(TFixtures): mixed  $scope
     */
    public function withFixtures(string $fixtures, Closure $scope): self
    {
        $scope($this->fixtures($fixtures));

        return $this;
    }

    /**
     * The journal's named inboxes, the main inbox among them, installed as the journal installs them.
     */
    public function installInboxes(): self
    {
        $this->asSystem(new InstallInboxesCommand(), 'inbox install');

        return $this;
    }

    /**
     * The agent is the member of the main inbox from now, as the main agent seated at this journal's desk.
     */
    public function assignMainAgent(Agent $agent): self
    {
        $mainId = Inbox::query()->withName(Inbox::MAIN)->firstOrFail()->id;
        $actor = ActorReference::of($agent);

        if (! InboxResolver::one($mainId)->resolve()->hasActiveMember($actor)) {
            InboxResolver::one($mainId)->resolve()->createInboxMember($actor, CarbonImmutable::now());
        }

        return $this;
    }

    /**
     * Another user of the journal, with a default inbox.
     */
    public function user(string $name): self
    {
        $this->makeUser($name);

        return $this;
    }

    /**
     * The user the naming verb makes, given back at once instead of read back by its name.
     */
    public function createUser(string $name): User
    {
        return $this->user($name)->userCalled($name);
    }

    /**
     * An agent of the local project, on the profile when one is named, running one session started as the journal
     * starts one, with its stack and a default inbox; the start is named after the agent.
     */
    public function agent(
        string $name,
        string|null $profile = null,
        string|NoProject|null $project = null,
    ): self {
        $this->idleAgent($name, $profile, $project);
        $this->startSession($name, trim($name));

        return $this;
    }

    /**
     * A child the parent agent dispatches as an agent dispatches one: started on the parent's own session account,
     * with the inbox they share and the brief in it. The child and its start are named in the test as in the journal.
     */
    public function subagent(
        string $parent,
        string $name,
        string $brief = 'Read the code.',
        string|null $profile = null,
    ): self {
        $this->assertNameFree($name);
        $accountId = $this->sessionOf($parent)->account_id;
        $dispatch = AgentDispatch::from([
            'name' => $name,
            'profile_key' => $this->profileKeyOf($profile)?->key,
            'driver' => self::TEST_DRIVER,
            'account_id' => $accountId,
            'model' => 'haiku',
            'effort' => 'low',
            'brief' => $brief,
        ]);
        $childId = $this->runAs($parent, new DispatchSubagentCommand($dispatch))->get()->agentId;
        $session = AgentResolver::one($childId)->resolve()->latestSession;
        $token = $this->newTokenFor($session);
        $this->agents[$name] = AgentResolver::one($childId)->resolve();
        $this->starts[$name] = new StartedSession($session, $token);
        $this->startNames[$name] = [$name];

        return $this;
    }

    /**
     * The id of the idle agent of the name in the local project, made the first time it is asked for: for a test that
     * acts as an agent by its id.
     */
    public function localAgentId(string $name): string
    {
        if (! array_key_exists($name, $this->agents)) {
            $this->idleAgent($name);
        }

        return $this->agents[$name]->id;
    }

    /**
     * The agent the naming verb makes, running its session, given back at once instead of read back by its name.
     */
    public function createAgent(string $name, string|null $profile = null): Agent
    {
        return $this->agent($name, $profile)->agentCalled($name);
    }

    /**
     * An agent, on the profile when one is named, with its default inbox and no session yet, in the local project or
     * the named one.
     */
    public function idleAgent(
        string $name,
        string|null $profile = null,
        string|NoProject|null $project = null,
    ): self {
        $name = trim($name);
        $this->assertNameFree($name);
        $this->installProfiles();
        $profileKey = $this->profileKeyOf($profile);
        $agent = Agent::create($name, $this->recordProjectOf($project), $profileKey);
        $this->inboxes->defaultOf(ActorReference::of($agent));
        $this->agents[$name] = $agent;
        $this->startNames[$name] = [];

        return $this;
    }

    /**
     * A new token that is the session's one credential from now on.
     */
    private function newTokenFor(AgentSession $session): string
    {
        $token = Str::random(64);
        $this->asSystem(new ReplaceSessionTokenCommand($session->id, SessionToken::digestOf($token)));

        return $token;
    }

    /**
     * One more session of the agent, opened as a start opens one, on a test account of the driver, with the token its
     * runs sign their calls with, and its base stack.
     */
    public function startSession(string $agent, string $start, string $driver = self::TEST_DRIVER): self
    {
        if (array_key_exists($start, $this->starts)) {
            throw FixtureRefused::occupiedAlias($start, 'start');
        }

        $model = $this->agentCalled($agent);
        $this->installProfiles();
        $account = $this->testAccountOf($driver);
        $started = $this->requests->during(static fn () => null, function () use ($model, $driver, $account) {
            $reserve = new OpenSessionCommand(
                $model->id,
                new SessionOptions(DriverKey::fromString($driver), $account->id, 'haiku', 'low'),
            );
            $session = AgentSessionResolver::one($this->asSystem($reserve)->get()->id)->resolve();

            return new StartedSession($session, $this->newTokenFor($session));
        });
        $this->starts[$start] = $started;
        $this->startNames[$agent][] = $start;
        $this->startAgents[$start] = $agent;

        return $this;
    }

    /**
     * An account of the driver under the label, as the owner adds one on the Accounts page.
     */
    public function account(string $label, string $driver = self::TEST_DRIVER): self
    {
        if (array_key_exists($label, $this->accounts)) {
            throw FixtureRefused::occupiedAlias($label, 'account');
        }

        $driverKey = DriverKey::fromString($driver);
        $this->accounts[$label] = Account::create($driverKey, $label, SignInMethod::ApiKey);

        return $this;
    }

    /**
     * The labelled account signed in: its driver's login file is in its folder, as a finished sign-in leaves it.
     */
    public function signInAccount(string $label): self
    {
        $account = $this->accountCalled($label);
        $file = basename($this->app->make(DriverService::class)->get($account->driver)->credentialsFile());
        $this->app->make(FileService::class)->write(FilePath::in(RootFolder::Accounts, "{$account->id}/{$file}"), '{}');

        return $this;
    }

    /**
     * The labelled account made its driver's default for new starts, as the owner switches it on in its detail.
     */
    public function chooseStartDefault(string $label): self
    {
        $this->accountCalled($label)->setStartDefaults(null, null, true);

        return $this;
    }

    public function accountCalled(string $label): Account
    {
        return $this->accounts[$label] ?? throw FixtureRefused::missingAlias('account', $label, self::OWNER);
    }

    /**
     * The account the naming verb makes, given back at once instead of read back by its label.
     */
    public function createAccount(string $label, string $driver = self::TEST_DRIVER): Account
    {
        return $this->account($label, $driver)->accountCalled($label);
    }

    /**
     * The driver's test account, added the first time a start of that driver needs it.
     */
    private function testAccountOf(string $driver): Account
    {
        $driverKey = DriverKey::fromString($driver);

        return $this->testAccounts[$driver] ??= Account::create(
            $driverKey,
            "Test {$driver} account",
            SignInMethod::ApiKey,
        );
    }

    /**
     * A project of the journal besides the local one.
     */
    public function project(string $name): self
    {
        if (array_key_exists($name, $this->projects)) {
            throw FixtureRefused::occupiedAlias($name, 'project');
        }

        $this->projects[$name] = Project::create(Str::slug($name), $name, self::isFolderNameTaken($name));

        return $this;
    }

    /**
     * The project the naming verb makes, given back at once instead of read back by its name.
     */
    public function createProject(string $name): Project
    {
        return $this->project($name)->projectCalled($name);
    }

    /**
     * The owner asked for these folders of the machine, which the updater has not bound yet: id => machine path; an
     * empty list starts the owner's asked list afresh.
     *
     * @param  array<string, string>  $folders
     */
    public function requestFolders(array $folders): self
    {
        $list = TestStorage::temporaryFile('asked-exports', 'list');
        $lines = array_map(fn (string $id, string $path) => "{$id} {$path}\n", array_keys($folders), $folders);
        $this->app->make(FileService::class)->write(FilePath::in(RootFolder::Project, $list), implode('', $lines));
        $this->app['config']->set('project-exports.asked', $list);

        return $this;
    }

    /**
     * The owner's welcome setup on a journal of their own machine, walked from its start to the named step the way the
     * owner would: on through the welcome, a folder of the machine connected by its command, past the accounts, on
     * to the end.
     */
    public function welcomeRunAt(string $stepKey): SetupRun
    {
        $this->owner()->asOwner(new EnterSetupsCommand());
        $run = SetupRun::query()->acrossActors()->where('setup_key', WelcomeSetup::KEY)->firstOrFail();
        $walk = [
            new ChooseSetupActionCommand($run->id, 1, 'continue'),
            new ChooseSetupActionCommand($run->id, 2, 'folder'),
            new IssueSetupCommandLineCommand($run->id, 3, 'welcome-walk'),
            new RecordProjectExportPathCommand('welcome-walk', '/srv/shop', 'owners-machine'),
            new ConfirmSetupFolderCommand($run->id, 4),
            new ChooseSetupActionCommand($run->id, 5, 'continue'),
            new ChooseSetupActionCommand($run->id, 6, 'continue'),
        ];

        foreach ($walk as $step) {
            if ($run->refresh()->step_key === $stepKey) {
                break;
            }

            $this->walkWelcomeStep($step);
        }

        return $run->refresh();
    }

    /**
     * One step of the welcome walk, sent the way it comes in: the folder's report from its command, the rest from the
     * owner.
     */
    private function walkWelcomeStep(Command $step): void
    {
        if ($step instanceof RecordProjectExportPathCommand) {
            $this->asSystem($step, 'folder report');

            return;
        }

        $this->asOwner($step);
    }

    /**
     * The arranged owner offered every setup and each set aside with Skip, so opening the journal shows Home.
     */
    public function setupsSetAside(): self
    {
        $this->asOwner(new EnterSetupsCommand());

        foreach (SetupRun::query()->acrossActors()->get() as $run) {
            $this->asOwner(new DismissSetupCommand($run->id, $run->revision));
        }

        return $this;
    }

    /**
     * The owner's welcome setup on its repository step, reached the way the owner would: on through the welcome, then
     * the folder step's choice to start from a GitHub repository instead.
     */
    public function welcomeRunAtRepository(): SetupRun
    {
        $run = $this->welcomeRunAt('connect');
        $this->asOwner(new ChooseSetupActionCommand($run->id, $run->revision, 'repository'));

        return $run->refresh();
    }

    /**
     * The journal runs on a server at this address rather than on the owner's machine.
     */
    public function hostedAt(string $address): self
    {
        $this->app['config']->set('app.url', $address);
        $this->app->forgetInstance(AppContext::class);
        $this->app->forgetScopedInstances();

        return $this;
    }

    /**
     * The updater refused the asked folders the last time it read them, for this reason.
     */
    public function refuseRequestedFolders(string $reason): self
    {
        $refusal = TestStorage::temporaryFile('export-refusal', 'txt');
        $this->app->make(FileService::class)->write(FilePath::in(RootFolder::Project, $refusal), "{$reason}\n");
        $this->app['config']->set('project-exports.refusal', $refusal);

        return $this;
    }

    /**
     * The installation exports these folders to the agent daemon, as its export list names them: id => machine path.
     *
     * @param  array<string, string>  $folders
     */
    public function exportFolders(array $folders): self
    {
        $list = TestStorage::temporaryFile('project-exports', 'list');
        $lines = array_map(fn (string $id, string $path) => "{$id} {$path}", array_keys($folders), $folders);
        $this->app->make(FileService::class)->write(
            FilePath::in(RootFolder::Project, $list),
            implode("\n", $lines)."\n",
        );
        $this->app['config']->set('project-exports.list', $list);

        return $this;
    }

    /**
     * The exported folder connected as a project under the label and verified ready, as its preparation settles it,
     * writable directly when asked and offering Git worktrees unless told not to; it is given back, its project named
     * by the label.
     */
    public function readyFolder(
        string $exportId,
        string $label,
        bool $isWritable = false,
        bool $allowsWorktrees = true,
    ): ProjectFolder {
        $project = Project::create("folder-{$exportId}", $label, self::isFolderNameTaken($label));
        $folder = $project->createProjectFolder($exportId);
        $folder->verify(
            $folder->operation_id,
            $folder->generation,
            "identity-{$exportId}",
            $isWritable ? null : 'export_not_writable',
            $allowsWorktrees ? null : 'not_a_plain_git_checkout',
        );

        return $folder;
    }

    /**
     * A folder on another machine linked as a project the way its folder line links it: the owner asks for a line,
     * its script reports the path, the machine's name and the folder key it made, and the owner confirms; the linked
     * folder is given back.
     */
    public function linkedFolder(string $path, string $hostMachineName, string $folderKey = ''): HostMachineFolder
    {
        $digest = hash('sha256', "{$hostMachineName}:{$path}");
        $attemptId = $this->asOwner(new IssueProjectExportAttemptCommand($digest))->get()->id;
        $key = $folderKey === '' ? bin2hex(random_bytes(32)) : $folderKey;
        $keyDigest = $this->app->make(OneTimeCode::class)->digestOf($key);
        $report = new RecordProjectExportPathCommand($digest, $path, $hostMachineName, $keyDigest);
        $this->asSystem($report, 'folder report');
        $this->asOwner(new ConfirmProjectExportAttemptCommand($attemptId))->get();

        return HostMachineFolder::query()->acrossActors()->where('path', $path)->sole();
    }

    /**
     * The browser's choice of the named project, as the owner's reads follow it from here on.
     */
    public function selectProject(string $name): self
    {
        $this->app->make(CurrentProject::class)->select(ProjectSelection::of($this->projectCalled($name)->id));

        return $this;
    }

    /**
     * The project selection of whoever acts, as a tool call of theirs sends it.
     */
    private function actingSelectionKey(): string
    {
        return $this->app->make(CurrentProject::class)->selection()->key();
    }

    /**
     * The browser's choice of All projects, the owner's selection when none is chosen.
     */
    public function inAllProjects(): self
    {
        $this->app->make(CurrentProject::class)->select(ProjectSelection::all());

        return $this;
    }

    /**
     * An inbox the two users or agents of these names share, both attached to it.
     */
    public function sharedInbox(string $first, string $second): self
    {
        $one = $this->actorCalled($first);
        $other = $this->actorCalled($second);

        if ($one->isSameAs($other)) {
            throw FixtureRefused::selfShare($first);
        }

        $key = InboxMemberGroup::of([$one, $other])->key();

        if (array_key_exists($key, $this->sharedInboxes)) {
            throw FixtureRefused::occupiedAlias("{$first} and {$second}", 'shared inbox');
        }

        $this->sharedInboxes[$key] = $this->inboxes->shared($one, $other);

        return $this;
    }

    /**
     * Starts a fresh request as the user or agent of this name, the actor of every command run after; a user's request
     * is signed in as that user.
     */
    public function actAs(string $name): self
    {
        if (array_key_exists($name, $this->agents)) {
            $session = $this->sessionOf($name);
            $this->app->forgetScopedInstances();
            $this->requests->asAgent($session->agent_id, $session->id);

            return $this;
        }

        $user = $this->userCalled($name);
        $this->app->forgetScopedInstances();
        $this->requests->asUser($user);

        return $this;
    }

    /**
     * The user of this name takes part in the journal's inboxes, as every enabled account does.
     */
    public function admitInboxMember(string $name): self
    {
        $this->userCalled($name);
        $this->members[$name] = true;

        return $this;
    }

    /**
     * Acts as the admitted user of this name, signed in under the authority an inbox member's sign-in gives it.
     */
    public function actAsInboxMember(string $name): self
    {
        if (! array_key_exists($name, $this->members)) {
            throw FixtureRefused::missingAlias('admitted inbox member', $name, self::OWNER);
        }

        $this->requests->asInboxMember($this->userCalled($name));

        return $this;
    }

    /**
     * Acts as no one: no user signed in and no actor set.
     */
    public function asGuest(): self
    {
        $this->requests->asGuest();

        return $this;
    }

    /**
     * Acts as the agent of a stack target a test made itself, under the authority its start gives it, keeping what the
     * request bound in its scope.
     */
    public function actAsAgentOf(StackTarget $target): self
    {
        $this->requests->asAgent($target->agentId, $target->sessionId);

        return $this;
    }

    /**
     * Acts as a user known only by its id, with no one signed in, for an id the journal may not hold; while the journal
     * has no owner, the first user to act by id stands in as the owner, as the tests that act by id expect, and a user
     * acting by id after it is another user.
     */
    public function actAsUserId(string $userId): self
    {
        if ($this->owner === null && ! $this->hasMockOwner) {
            $this->app->instance(AccessConfiguration::class, new AccessConfiguration($userId));
            $this->hasMockOwner = true;
        }

        $this->requests->asUserId($userId);

        return $this;
    }

    /**
     * Puts back the actor the journal had set, as after one of the journal's own requests; a request a test sends
     * itself ends this way too.
     */
    public function reselect(): self
    {
        $this->requests->reselect();

        return $this;
    }

    /**
     * Acts as an agent known only by its id, which need not exist, with no session bound.
     */
    public function actAsAgentId(string $agentId): self
    {
        $this->requests->asAgentId($agentId);

        return $this;
    }

    /**
     * Runs the command unkeyed as the agent of this id, in a request scope of its own, leaving that agent acting.
     *
     * @template TResult
     *
     * @param  Command<TResult>  $command
     * @return TResult
     */
    public function runAsAgentId(string $agentId, Command $command): mixed
    {
        $this->app->forgetScopedInstances();

        return $this->actAsAgentId($agentId)->runUnkeyed($command)->get();
    }

    /**
     * Acts as an agent and session known only by their ids, which need not exist.
     */
    public function actAsAgentIds(string $agentId, string $sessionId): self
    {
        $this->requests->asAgent($agentId, $sessionId);

        return $this;
    }

    /**
     * Puts the journal's server clock, the time every command reads, at the moment given; Carbon keeps its own time.
     */
    public function useServerClockAt(CarbonImmutable $now): self
    {
        $this->serverClock = new FakeServerClock($now);
        $this->app->instance(ServerClock::class, $this->serverClock);

        return $this;
    }

    /**
     * Moves the server clock useServerClockAt() set; Carbon stays where it is.
     */
    public function moveServerClockTo(CarbonImmutable $later): self
    {
        $clock = $this->serverClock ?? throw FixtureRefused::noServerClock();
        $clock->set($later);

        return $this;
    }

    /**
     * Makes every random string the application asks for the given text, so a plan holding one reads the same each run.
     */
    public function fixRandomStrings(string $text): self
    {
        Str::createRandomStringsUsing(fn () => $text);

        return $this;
    }

    /**
     * Moves Carbon's time, what now() gives in the test and the application; the server clock stays where it is.
     */
    public function travelTo(CarbonImmutable $later): self
    {
        Carbon::setTestNow($later);
        CarbonImmutable::setTestNow($later);

        return $this;
    }

    /**
     * A message the user or agent of this name posts to the inbox, under the inbox's next number.
     */
    public function postMessage(string $sender, Inbox $inbox, string $body): Message
    {
        return $this->inboxes->postMessage($inbox, $this->agents[$sender] ?? $this->userCalled($sender), $body);
    }

    public function ownerUser(): User
    {
        return $this->owner ?? throw FixtureRefused::noOwner();
    }

    public function userCalled(string $name): User
    {
        return $this->users[$name] ?? throw FixtureRefused::missingAlias('user', $name, self::OWNER);
    }

    public function rememberAgent(string $name, Agent $agent): self
    {
        $this->assertNameFree($name);
        $this->agents[$name] = $agent;
        $this->startNames[$name] = [];

        return $this;
    }

    public function agentCalled(string $name): Agent
    {
        return $this->agents[$name] ?? throw FixtureRefused::missingAlias('agent', $name, self::OWNER);
    }

    /**
     * The one session of the agent; an agent started more than once names its start with sessionCalled().
     */
    public function sessionOf(string $agentName): AgentSession
    {
        return $this->startOf($agentName)->session;
    }

    public function startOf(string $agentName): StartedSession
    {
        $names = $this->startNames[$agentName] ?? throw FixtureRefused::missingAlias('agent', $agentName, self::OWNER);

        if (count($names) !== 1) {
            throw FixtureRefused::notOneStart($agentName, count($names));
        }

        return $this->starts[$names[0]];
    }

    public function sessionCalled(string $start): AgentSession
    {
        return $this->startCalled($start)->session;
    }

    public function startCalled(string $start): StartedSession
    {
        return $this->starts[$start] ?? throw FixtureRefused::missingAlias('start', $start, self::OWNER);
    }

    /**
     * A new agent of this name on the profile, in the local project or the named one, started once in a session named
     * after it, as a TestStart that signs with the credential the start was issued.
     */
    public function signedStart(
        string $name,
        string|null $profile = null,
        string|NoProject|null $project = null,
    ): TestStart {
        return $this->idleAgent($name, $profile, $project)->startSession($name, $name)->testStartCalled($name);
    }

    /**
     * The start's session heartbeats now, as a running agent's does, so a signed call of it sends no heartbeat of its
     * own.
     */
    public function heartbeatOf(TestStart|string $start): self
    {
        $session = $start instanceof TestStart ? $start->session : $this->sessionCalled($start);
        $this->requests->during(
            fn () => $this->requests->asAgent($session->agent_id, $session->id),
            fn () => $this->run(new RecordHeartbeatCommand($session->id)),
        );

        return $this;
    }

    /**
     * The named start as a TestStart that signs with the credential the start was issued, making nothing new.
     */
    public function testStartCalled(string $start): TestStart
    {
        $started = $this->startCalled($start);

        return TestStart::of($this->agentCalled($this->startAgents[$start]), $started->session, $started->token);
    }

    public function projectCalled(string $name): Project
    {
        return $this->projects[$name] ?? throw FixtureRefused::missingAlias('project', $name, self::OWNER);
    }

    /**
     * The default inbox of the user or agent of this name.
     */
    public function inboxCalled(string $name): Inbox
    {
        return $this->remembered[$name] ?? $this->inboxes->defaultOf($this->actorCalled($name));
    }

    /**
     * Keeps an inbox a command made under a name, for inboxCalled() to give back.
     */
    public function rememberInbox(string $name, Inbox $inbox): self
    {
        if (array_key_exists($name, $this->remembered)) {
            throw FixtureRefused::occupiedAlias($name, 'inbox');
        }

        $this->remembered[$name] = $inbox;

        return $this;
    }

    /**
     * The inboxes of actors the journal does not name: an actor's own inbox, an inbox two actors share and a numbered
     * post.
     */
    public function inboxes(): FixtureInboxBuilder
    {
        return $this->inboxes;
    }

    public function sharedInboxOf(string $first, string $second): Inbox
    {
        $key = InboxMemberGroup::of([$this->actorCalled($first), $this->actorCalled($second)])->key();

        return $this->sharedInboxes[$key]
            ?? throw FixtureRefused::missingAlias('shared inbox', "{$first} and {$second}", self::OWNER);
    }

    /**
     * The user or agent of this name as the journal names an actor.
     */
    public function actorCalled(string $name): ActorReference
    {
        return ActorReference::of($this->userOrAgentCalled($name));
    }

    public function userOrAgentCalled(string $name): User|Agent
    {
        return $this->agents[$name] ?? $this->userCalled($name);
    }

    /**
     * Runs the command under a new request key as the user or agent of this name, and puts the selection back after.
     *
     * @template TResult
     *
     * @param  Command<TResult>  $command
     * @return Option<TResult>
     */
    public function runAs(string $name, Command $command): Option
    {
        $select = array_key_exists($name, $this->agents)
            ? fn () => $this->requests->asAgent($this->sessionOf($name)->agent_id, $this->sessionOf($name)->id)
            : fn () => $this->requests->asUser($this->userCalled($name));

        return $this->requests->during($select, fn () => $this->run($command));
    }

    private function makeUser(string $name): User
    {
        $name = trim($name);
        $this->assertNameFree($name);
        $user = User::factory()->create(['name' => $name]);
        $this->users[$name] = $user;
        $this->inboxes->defaultOf(ActorReference::of($user));

        return $user;
    }

    /**
     * Users and agents share one set of names, so a second actor under a name already given is refused before its row.
     */
    private function assertNameFree(string $name): void
    {
        if (array_key_exists($name, $this->users)) {
            throw FixtureRefused::occupiedAlias($name, 'user');
        }

        if (array_key_exists($name, $this->agents)) {
            throw FixtureRefused::occupiedAlias($name, 'agent');
        }
    }

    /**
     * The project an agent's records belong to: the named one, the local one by default, or none.
     */
    private function recordProjectOf(string|NoProject|null $project = null): Project|null
    {
        if ($project instanceof NoProject) {
            return null;
        }

        return $project === null ? TestProjectFactory::local() : $this->projectCalled($project);
    }

    /**
     * Whether another project's folder already has the name a project of the label asks for.
     */
    private static function isFolderNameTaken(string $label): bool
    {
        $folderName = Project::resolveFolderName($label);

        return Project::query()->withFolderName($folderName)->exists();
    }
}
