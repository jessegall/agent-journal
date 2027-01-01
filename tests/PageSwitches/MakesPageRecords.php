<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Claude\TerminalDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Domains\ClassSelection;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\JournalClass;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\RequestLog\Commands\RecordServedRequest\RecordServedRequestCommand;
use App\Engine\RequestLog\Data\RecordServedRequestData;
use App\Engine\RequestLog\Models\RequestLogEntry;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\Help\HelpFronts;
use Carbon\CarbonImmutable;
use Domain\Artifacts\Commands\CreateArtifact\CreateArtifactCommand;
use Domain\Artifacts\Data\CreateArtifactData;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Tests\Support\PublishesArtifacts;
use Domain\Artifacts\Tests\Support\SeedsDesignSystems;
use Domain\Automation\Commands\CreateAutomation\CreateAutomationCommand;
use Domain\Automation\Commands\CreateAutomationDraft\CreateAutomationDraftCommand;
use Domain\Automation\Data\ChosenActionData;
use Domain\Automation\Data\CreateAutomationData;
use Domain\Automation\Data\CreateAutomationDraftData;
use Domain\Automation\Data\SaidTriggerData;
use Domain\Books\Commands\CreateBook\CreateBookCommand;
use Domain\Books\Commands\CreateBookPage\CreateBookPageCommand;
use Domain\Books\Data\CreateBookData;
use Domain\Books\Data\CreateBookPageData;
use Domain\Books\Enums\BookType;
use Domain\Books\Models\Book;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Domain\Core\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Demos\Commands\CreateDemo\CreateDemoCommand;
use Domain\Demos\Data\MakeDemoData;
use Domain\Demos\Jobs\RemoveDemoContainers;
use Domain\Demos\Jobs\StartDemoRun;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\UpdateDocument\UpdateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Data\UpdateDocumentData;
use Domain\Instructions\Commands\CreateUserInstruction\CreateUserInstructionCommand;
use Domain\Instructions\Commands\UpdateUserInstruction\UpdateUserInstructionCommand;
use Domain\Instructions\Data\CreateUserInstructionData;
use Domain\Instructions\Data\UpdateUserInstructionData;
use Domain\Machines\Tests\Concerns\ConnectsMachines;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Metrics\Commands\StoreMetricPoints\StoreMetricPointsCommand;
use Domain\Metrics\Dto\MetricBatch;
use Domain\Metrics\Dto\MetricLabels;
use Domain\Metrics\Dto\PointDraft;
use Domain\Notes\Commands\CreateNote\CreateNoteCommand;
use Domain\Notes\Data\CreateNoteData;
use Domain\Notifications\Tests\Support\SeedsNotifications;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Data\CreatePlanData;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Scripts\Tests\Support\SeedsScripts;
use Domain\Secrets\Commands\CreateSecret\CreateSecretCommand;
use Domain\Secrets\Data\CreateSecretData;
use Domain\Secrets\Data\SecretValueData;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Commands\UpdateSkill\UpdateSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Data\UpdateSkillData;
use Domain\Tags\Commands\TagRecords\TagRecordsCommand;
use Domain\Tags\Data\TagRecordsData;
use Domain\Tags\Models\Tag;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Terminals\Commands\RegisterTerminalSession\RegisterTerminalSessionCommand;
use Domain\Terminals\Data\CreateTerminalChatData;
use Domain\Terminals\Data\TerminalAgentData;
use Domain\Terminals\Models\TerminalChat;
use Domain\Toolkits\Commands\ImportToolkitCatalogue\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Tests\Support\SeedsToolkitImages;
use Domain\Toolkits\Tests\Support\UsesTestCatalogues;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Override;
use Tests\Drivers\SeenDocker;
use Tests\Engine\Extensions\SeedsExtensions;
use Tests\Fixtures\HelpFronts\PlayedHelpFront;
use Tests\Support\RecordsHealth;
use Tests\Support\SeedsSystemLog;

/**
 * Makes a record for each sort of address a page of the journal has, for a test that opens every page.
 */
trait MakesPageRecords
{
    use ConnectsMachines;
    use PublishesArtifacts;
    use RecordsHealth;
    use RecordsNativeChildren;
    use SeedsDesignSystems;
    use SeedsDockItems;
    use SeedsExtensions;
    use SeedsInbox;
    use SeedsNotifications;
    use SeedsProfiles;
    use SeedsScripts;
    use SeedsSystemLog;
    use SeedsToolCalls;
    use SeedsToolkitImages;
    use StartsBackgroundProcesses;
    use UsesTestCatalogues;

    private const string CODE_FILE = 'notes.md';

    /**
     * How many records were made, so each has a name of its own.
     */
    private int $made = 0;

    /**
     * Whether the agent of a chat works at the terminal of its user.
     */
    private bool $hasLocalAgent = false;

    /**
     * The name the driver gave the child agent that was started last.
     */
    private string $childKey = '';

    /**
     * Whether another chat with the same agent stands beside a chat, as a tab of its own.
     */
    private bool $hasChatBeside = false;

    /**
     * The pages of the journal itself: those of a plugin, a service and the first steps need another state or other
     * records, and a test of their own opens them.
     */
    #[Override]
    protected static function opens(string $address): bool
    {
        $isSeparate = in_array(explode('/', $address)[0], ['integrations', 'join', 'login', 'setup'], true);

        return ! $isSeparate && ! PluginPageSwitchTest::opens($address);
    }

    /**
     * Signs in an owner of the journal, with what the pages need beside the records in their addresses.
     */
    protected function openJournal(string $address): void
    {
        config([
            'app.env' => 'local',
            'projects.host_folder' => '/Users/someone/projects',
        ]);

        $this->fakeSecrets();

        // Bound and not given as one object, as each visit forgets what the visit before it made.
        $this->app->bind(DockerService::class, SeenDocker::class);

        if ($address === 'help/journal') {
            $this->playHelpFront();
        }

        $user = $this->actingOwner();
    }

    /**
     * Has an extension fill the first page of the help, as the help of the journal has a page of its own only then.
     */
    private function playHelpFront(): void
    {
        $journal = $this->createStub(Journal::class);
        $front = new JournalClass(PlayedHelpFront::class, JournalClass::ENGINE);

        $journal->method('extensions')->willReturn(new ClassSelection([$front]));

        $this->app->when(HelpFronts::class)->needs(Journal::class)->give(static fn (): Journal => $journal);
    }

    /**
     * Makes a record for the last part of the address, which holds the values of the parts before it.
     *
     * @param  string  $address  up to and with the part, such as documents/{document}
     * @param  array<string, string>  $records  what was made for the parts before it, by their address
     * @return string
     */
    protected function recordAt(string $address, array $records): string
    {
        $this->made++;

        return match ($address) {
            'accounts/{account}' => $this->codexAccount("Account {$this->made}"),
            'agents/{agent}' => $this->agentOn($this->codexAccount("Agent {$this->made}"))->id,
            'artifacts/{artifact}' => $this->artifact(),
            'artifacts/{artifact}/components/{component}' => 'Button',
            'automations/{automation}' => $this->automation(),
            'automations/{draft}' => $this->automationDraft(),
            'books/new/{type}' => BookType::FunctionalDesign->value,
            'books/{book}' => $this->book(),
            'books/{book}/pages/{page}' => $this->bookPageIn($records['books/{book}']),
            'chats/{inbox}', 'inboxes/{inbox}' => $this->chat(),
            'chats/{inbox}/agent-messages/{record}' => $this->conversationOfAgents($records['chats/{inbox}']),
            'chats/{inbox}/subagents/{record}' => $this->childIn($records['chats/{inbox}']),
            'chats/{inbox}/terminal/{record}' => $this->commandIn($records['chats/{inbox}'], "call-{$this->made}"),
            'chats/{inbox}/documents/{record}', 'documents/{document}' => $this->document(),
            'chats/{inbox}/memories/{record}', 'memories/{memory}' => $this->memory(),
            'chats/{inbox}/notes/{record}', 'notes/{note}' => $this->note(),
            'chats/{inbox}/plans/{record}', 'plans/{plan}' => $this->plan(),
            'chats/{inbox}/questions/{record}', 'questions/{question}' => $this->question(),
            'metrics/{metric}' => $this->metric(),
            'tags/{tag}' => $this->tag(),
            'chats/{inbox}/tasks/{record}', 'tasks/{task}' => $this->task(),
            'comments/{comment}' => $this->comment(),
            'demos/{slug}' => $this->demo(),
            'documents/{document}/revisions/{revision}',
            'instructions/{instruction}/revisions/{revision}',
            'books/{book}/pages/{page}/revisions/{revision}',
            'skills/{skill}/revisions/{revision}',
            'artifacts/{artifact}/versions/{version}' => '1',
            'files/{upload}' => $this->file(),
            'help/guide/{page}' => $this->made % 2 === 0 ? 'pages' : 'records',
            'help/subjects/{subject}' => $this->made === 1 ? 'automation' : 'tasks',
            'help/subjects/{subject}/{page}' => match ($records['help/subjects/{subject}']) {
                'automation' => 'checks',
                default => 'how-tasks-work',
            },
            'help/tools/{tool}' => $this->made % 2 === 0 ? 'tasks_create' : 'automations_create',
            'images/{image}' => $this->image(),
            'instructions/built-in/{piece}' => $this->made % 2 === 0 ? 'access' : 'journal',
            'instructions/{instruction}' => $this->instruction(),
            'notifications/{notification}' => $this->notificationFor($this->viewer()->actorId())->id,
            'profiles/{profile}' => $this->profile()->id,
            'projects/{project}', 'tasks/projects/{project}' => $this->project(),
            'scripts/{script}' => $this->script()->id,
            'scripts/{script}/chat/{inbox}' => $this->scriptChat($records['scripts/{script}']),
            'secrets/{secret}' => $this->secret(),
            'settings/domains/{domain}' => $this->made === 1 ? 'scripts' : 'memory',
            'settings/extensions/versions/{version}' => $this->keptVersion("switch-{$this->made}")->id,
            'settings/extensions/{extension}' => $this->keptVersion("shown-{$this->made}")->extensionId,
            'settings/health/{measure}' => $this->healthMeasure(),
            'settings/machines/{machine}' => $this->connectedMachine("Machine {$this->made}")->id,
            'settings/processes/{process}' => $this->backgroundProcess(),
            'settings/request-log/{entry}' => $this->servedRequest(),
            'settings/services/{container}' => "journal-fake-app-{$this->made}",
            'settings/system-log/{entry}' => $this->loggedError("broken {$this->made}"),
            'skills/{skill}' => $this->skill(),
            'tasks/actors/{actor}' => $this->agentOn($this->codexAccount("Actor {$this->made}"))->actorId,
            'toolkits/tools/{entry}' => $this->toolkitEntry($this->made % 2 === 0 ? 'python' : 'php'),
            'toolkits/{entry}' => $this->toolkitEntry($this->made % 2 === 0 ? 'python-toolkit' : 'php-toolkit'),
        };
    }

    /**
     * Who is signed in.
     */
    private function viewer(): Actor
    {
        return $this->current()->actor();
    }

    /**
     * A process an agent started with its tool for it, by its id.
     */
    private function backgroundProcess(): string
    {
        $agent = $this->agentOn($this->codexAccount("Worker {$this->made}"));

        $chat = $this->openInbox("Tests {$this->made}", $this->viewer());

        return $this->backgroundProcessOf($agent, $chat->id, "tests {$this->made}", 'make');
    }

    /**
     * An automation in a chat of the viewer, by its id.
     */
    private function automation(): string
    {
        $chat = $this->openInbox("Release {$this->made}", $this->viewer());
        $chatReference = RecordReference::to(Inbox::class, $chat->id);
        $action = new ChosenActionData('chat.send_message', ['text' => 'Summary']);
        $data = CreateAutomationData::new('Release watch', $chatReference->toText(), SaidTriggerData::word('Ready'), $action);

        return $this->dispatch(new CreateAutomationCommand($data))->id;
    }

    /**
     * A draft of an automation in a chat of the viewer, by its id.
     */
    private function automationDraft(): string
    {
        $agent = $this->agentOn($this->codexAccount("Drafter {$this->made}"));
        $chat = $this->openInbox("Draft {$this->made}", [$this->viewer(), $agent]);
        $chatReference = RecordReference::to(Inbox::class, $chat->id);
        $data = CreateAutomationDraftData::new($chatReference->toText(), ['title' => 'Release watch']);

        return $this->dispatch(new CreateAutomationDraftCommand($data))->id;
    }

    /**
     * A chat of the viewer with an agent that started a child agent, by its id.
     */
    private function chat(): string
    {
        [$chatId, $runId] = $this->hasLocalAgent ? $this->terminalChat() : $this->containerChat();

        $this->childKey = "child-{$this->made}";

        $this->play($runId, 'claude', 'subagent start', $this->childKey);

        $this->domain(InboxesApi::class)->send($chatId, "Hello {$this->made}");

        return $chatId;
    }

    /**
     * A chat whose agent runs in a container of the journal, by its id, with the run of its turn. Another chat of the two
     * can stand beside it.
     *
     * @return array{string, string}
     */
    private function containerChat(): array
    {
        $agent = $this->agentOn($this->codexAccount("Host {$this->made}"));

        if ($this->hasChatBeside) {
            $this->openInbox("Beside {$this->made}", [$this->viewer(), $agent]);
        }

        $chatId = $this->openInbox("Talk {$this->made}", [$this->viewer(), $agent])->id;

        return [$chatId, $this->startChatRun($agent, $chatId, Str::random(), TerminalDriver::class)];
    }

    /**
     * A chat whose agent runs in a terminal of the viewer, by its id, with the run of that terminal.
     *
     * @return array{string, string}
     */
    private function terminalChat(): array
    {
        $run = $this->dispatch(new RegisterTerminalSessionCommand(
            $this->project(),
            TerminalAgentData::new("Host {$this->made}", 'haiku', 'low'),
            DriverRun::hashOf(Str::random()),
            new ClaudeAccountProvider(),
            CreateTerminalChatData::new(Str::lower(Str::random())),
        ));

        return [TerminalChat::query()->forRun($run->id)->firstOrFail()->inbox_id, $run->id];
    }

    /**
     * The agent of the chat.
     */
    private function agentIn(string $chatId): Actor
    {
        $members = $this->domain(InboxesApi::class)
            ->findMany(InboxFilters::all()->withMembers()->only([$chatId]))
            ->sole()
            ->members
            ->getOrElse(new Collection());

        $agentId = $members->pluck('actorId')->reject($this->viewer()->actorId())->first();

        return $this->app->make(ActorResolver::class)->actorOf($agentId);
    }

    /**
     * @param  string  $chatId
     * @return string
     */
    private function childIn(string $chatId): string
    {
        return $this->newestChildIn($chatId)->id;
    }

    /**
     * What the agent of the chat and another one wrote each other, by its inbox.
     */
    private function conversationOfAgents(string $chatId): string
    {
        $agent = $this->agentIn($chatId);
        $other = $this->agentOn($this->codexAccount("Other {$this->made}"));

        $shared = $this->openInbox('Tests', [$agent, $other])->id;

        $this->asActor($agent, fn () => $this->domain(InboxesApi::class)->send($shared, 'Do the tests pass?'));

        return $shared;
    }

    /**
     * A design of the viewer with two versions of one screen, by its id.
     */
    private function artifact(): string
    {
        $this->fakeArtifactDisk();

        $data = CreateArtifactData::new(type: ArtifactType::Design, title: "Screens {$this->made}");
        $id = $this->dispatch(new CreateArtifactCommand($data))->id;

        $this->publish($this->viewer(), $id, 0, [
            $this->index('home'),
            [
                'path' => 'screens/home.html',
                'text' => "<h1>Screen {$this->made}</h1>",
            ],
        ]);

        $this->publish($this->viewer(), $id, 1, [
            [
                'path' => 'screens/home.html',
                'text' => "<h1>Screen {$this->made} again</h1>",
            ],
        ]);

        return $id;
    }

    /**
     * The design systems made for the addresses of their tabs.
     *
     * @var list<string>
     */
    private array $designSystems = [];

    private bool $isArtifactDiskFaked = false;

    /**
     * The tabs of a design system stand under an artifact too, which then has to be a design system.
     *
     * @param  string  $address
     * @param  array<string, string>  $records
     * @return string
     */
    protected function addressWith(string $address, array &$records): string
    {
        $isTab = preg_match('#\Aartifacts/\{artifact\}/(styles|components|rules)#', $address) === 1;

        if ($isTab && ! in_array($records['artifacts/{artifact}'] ?? '', $this->designSystems, true)) {
            $records['artifacts/{artifact}'] = $this->designSystem();
        }

        $filled = parent::addressWith($address, $records);

        if ($address === 'projects/{project}/code/{path?}') {
            return str_replace('{path?}', self::CODE_FILE, $filled);
        }

        return str_replace('/{at?}', '', $filled);
    }

    /**
     * A design system the viewer brought in, by its id.
     */
    private function designSystem(): string
    {
        $this->fakeArtifactDisk();

        return $this->designSystems[] = $this->systemOf($this->viewer());
    }

    /**
     * Fakes the disk of artifacts once, as a second time would take the files of the first with it.
     */
    private function fakeArtifactDisk(): void
    {
        if (! $this->isArtifactDiskFaked) {
            Storage::fake('artifacts');

            $this->isArtifactDiskFaked = true;
        }
    }

    /**
     * A secret with a name of its own.
     */
    private function secret(): string
    {
        $data = CreateSecretData::new("Build server {$this->made}", SecretValueData::new('secret words'));

        return $this->dispatch(new CreateSecretCommand($data))->id;
    }

    /**
     * A document with an earlier version.
     */
    private function document(): string
    {
        $data = CreateDocumentData::new(title: "Guide {$this->made}", abstract: 'What it says.', body: 'First.');
        $documentId = $this->dispatch(new CreateDocumentCommand($data))->id;

        $this->travel(1)->hours();

        $this->dispatch(new UpdateDocumentCommand($documentId, UpdateDocumentData::new(body: 'Second.')));

        return $documentId;
    }

    /**
     * A skill with an earlier version.
     */
    private function skill(): string
    {
        $data = CreateSkillData::new(name: "Releases {$this->made}", description: 'Before a release.', body: 'First.');
        $skillId = $this->dispatch(new CreateSkillCommand($data))->id;

        $this->travel(1)->hours();

        $this->dispatch(new UpdateSkillCommand($skillId, UpdateSkillData::new(body: 'Second.')));

        return $skillId;
    }

    /**
     * A piece of instructions with an earlier version.
     */
    private function instruction(): string
    {
        $data = CreateUserInstructionData::new("Tone {$this->made}", 'First.');
        $instructionId = $this->dispatch(new CreateUserInstructionCommand($data))->id;

        $this->travel(1)->hours();

        $this->dispatch(new UpdateUserInstructionCommand($instructionId, UpdateUserInstructionData::new(body: 'Second.')));

        return $instructionId;
    }

    /**
     * @return string
     */
    private function memory(): string
    {
        $data = CreateMemoryData::new(text: "Run the tests {$this->made}.", weight: 9);

        return $this->dispatch(new CreateMemoryCommand($data))->id;
    }

    /**
     * @return string
     */
    private function note(): string
    {
        $data = CreateNoteData::new("Address {$this->made}", 'The server is 203.0.113.7.', $this->project());

        return $this->dispatch(new CreateNoteCommand($data))->id;
    }

    /**
     * A measure the journal keeps, which has a page once it was measured.
     */
    private function healthMeasure(): string
    {
        $measure = HealthMeasure::cases()[$this->made % 2];

        // Measured ahead of time, so it is still read after the minutes that pass between the events of a test.
        $this->travel(1)->hours();
        $this->measure($measure, 50);
        $this->travel(-1)->hours();

        return $measure->value;
    }

    /**
     * @return string
     */
    private function book(): string
    {
        $data = CreateBookData::new("Planner {$this->made}", chapters: ['Bookings']);

        return $this->dispatch(new CreateBookCommand($data))->id;
    }

    /**
     * @param  string  $bookId
     * @return string
     */
    private function bookPageIn(string $bookId): string
    {
        $chapterId = Book::query()->findOrFail($bookId)->chapters()->firstOrFail()->id;
        $data = CreateBookPageData::new("Repairs {$this->made}", 'It fits, or not.');

        return $this->dispatch(new CreateBookPageCommand($bookId, $chapterId, $data))->id;
    }

    /**
     * @return string
     */
    private function plan(): string
    {
        $data = CreatePlanData::new(title: "Ship it {$this->made}", brief: 'Release 6.');

        return $this->dispatch(new CreatePlanCommand($data))->id;
    }

    /**
     * @return string
     */
    private function question(): string
    {
        $data = CreateQuestionData::new(title: "Which database {$this->made}?", context: 'Postgres or SQLite.');

        return $this->dispatch(new CreateQuestionCommand($data))->id;
    }

    /**
     * @param  Option  $projectId
     * @return string
     */
    private function task(Option $projectId = new None()): string
    {
        $projectId = $projectId->getOrCall($this->project(...));
        $data = CreateTaskData::new("Fix the socket {$this->made}", brief: 'It drops.', project: $projectId);

        return $this->dispatch(new CreateTaskCommand($data))->id;
    }

    /**
     * @return string
     */
    private function comment(): string
    {
        $data = CreateCommentData::new(text: "This needs a test {$this->made}.", record: "task:{$this->task()}");

        return $this->dispatch(new CreateCommentCommand($data))->id;
    }

    /**
     * A metric of the viewer with one number, by its id.
     */
    private function metric(): string
    {
        $point = new PointDraft((string) $this->made, CarbonImmutable::now(), false, MetricLabels::sorted([]));
        $batch = new MetricBatch("Visitors {$this->made}", [$point]);

        return $this->dispatch(new StoreMetricPointsCommand($batch))->metricId;
    }

    /**
     * A demo of a project, by the last part of its address.
     */
    private function demo(): string
    {
        Bus::fake([StartDemoRun::class, RemoveDemoContainers::class]);

        $data = MakeDemoData::from([
            'commit' => 'b814c9e762952cfaab98b42da057897833155276',
            'name' => "Shop {$this->made}",
            'file' => 'Dockerfile',
            'service' => 'web',
            'port' => 8080,
        ]);

        return $this->dispatch(new CreateDemoCommand($this->project(), $data))->slug;
    }

    /**
     * @return string
     */
    private function tag(): string
    {
        $name = "subject {$this->made}";

        $this->dispatch(new TagRecordsCommand(TagRecordsData::new(["task:{$this->task()}"], [$name])));

        return Tag::query()->named($name)->sole()->id;
    }

    /**
     * @return string
     */
    private function project(): string
    {
        $folder = "/Users/someone/projects/project-{$this->made}";
        $data = CreateProjectData::new(name: "Project {$this->made}", folder: $folder);

        return $this->dispatch(new CreateProjectCommand($data))->id;
    }

    /**
     * A file given in a chat.
     */
    private function file(): string
    {
        $chat = $this->openInbox('Files', [$this->viewer()]);
        $file = UploadedFile::fake()->createWithContent("notes-{$this->made}.md", '# Notes');

        return $this->dispatch(new CreateUploadCommand($chat->id, CreateUploadData::new($file)))->id;
    }

    /**
     * A chat that was started about the script.
     */
    private function scriptChat(string $scriptId): string
    {
        $this->codexAccount("Work {$this->made}");

        $this->post(route('scripts.chat.store', $scriptId), ['body' => 'Hello']);

        $chats = $this->domain(InboxesApi::class)->findMany(InboxFilters::forActor($this->viewer()));

        return $chats->sortByDesc('id')->firstOrFail()->id;
    }

    /**
     * A request the journal logged.
     */
    private function servedRequest(): string
    {
        $data = RecordServedRequestData::new('GET', "/tasks/{$this->made}", status: 200, durationMs: 5);

        $this->dispatch(new RecordServedRequestCommand($data));

        return RequestLogEntry::query()->newestFirst()->firstOrFail()->id;
    }

    /**
     * An image with one toolkit.
     */
    private function image(): string
    {
        $this->toolkitEntry('php-toolkit');

        return $this->createImage("Image {$this->made}", ['php-toolkit'])->id;
    }

    /**
     * The entry of the shipped catalogue, which is read the first time one is needed.
     */
    private function toolkitEntry(string $key): string
    {
        if (! ToolkitEntry::query()->exists()) {
            $this->dispatch(new ImportToolkitCatalogueCommand());
        }

        return $this->entryWithKey($key)->id;
    }
}
