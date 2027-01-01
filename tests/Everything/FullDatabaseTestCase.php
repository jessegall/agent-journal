<?php

declare(strict_types=1);

namespace Tests\Everything;

use App\Drivers\Contracts\LockedFileSource;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Docker\Contracts\DiskSpaceReader;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Drivers\Accounts\Jobs\RunAccountLogin;
use App\Engine\Extensions\Jobs\FetchExtension;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Http\Contracts\DnsHostResolver;
use App\Engine\Options\Some;
use App\Engine\Secrets\Contracts\SecretStorage;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sharing\Jobs\EraseShareSecret;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Models\User;
use Domain\Chat\Commands\CreateDockItem\CreateDockItemCommand;
use Domain\Chat\Data\CreateDockItemData;
use Domain\Core\Agents\Contracts\UserChats;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Upload;
use Domain\Demos\Commands\IssueDemoTicket\IssueDemoTicketCommand;
use Domain\Demos\Commands\ReadyDemoRun\ReadyDemoRunCommand;
use Domain\Demos\Data\DemoRunData;
use Domain\Demos\Jobs\InstallDemoRuntime;
use Domain\Demos\Jobs\StartDemoRun;
use Domain\Demos\Models\Demo;
use Domain\Demos\Support\DemoAddress;
use Domain\Demos\Tests\Support\FakesDemoMachine;
use Domain\Machines\Commands\RecordMachineReport\RecordMachineReportCommand;
use Domain\Machines\Data\MachineStateData;
use Domain\Machines\Tests\Concerns\ReachesConnectionService;
use Domain\Machines\Tests\Concerns\SealsProgram;
use Domain\Plugins\Jobs\RunDashboardTool;
use Domain\Plugins\Jobs\RunPluginCheck;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Contracts\CommitExporter;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Data\PreparedCheckoutData;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Models\Project;
use Domain\Screenshots\Jobs\InstallBrowserImage;
use Domain\Screenshots\Tests\Support\FakesBrowser;
use Domain\Scripts\ScriptsDomain;
use Domain\Terminals\Support\MachinePresence;
use Domain\Terminals\Support\TerminalSecret;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Override;
use Tests\Drivers\SeenDocker;
use Tests\Drivers\SeenFileSource;
use Tests\Everything\Calls\Caller;
use Tests\Everything\Database\FullDatabase;
use Tests\Everything\Database\MakesWholeJournal;
use Tests\Extension\ExtensionJobs;
use Tests\PageSwitches\PageTestCase;
use Tests\Support\ConfirmsPasswords;
use Tests\Support\FakeSecretStorage;
use Tests\Support\NamedHostResolver;

/**
 * The base of every test that works in a journal full of records. The first one of a run fills the database when nobody
 * did yet; every test takes back what it changed.
 */
abstract class FullDatabaseTestCase extends PageTestCase
{
    use ConfirmsPasswords;
    use FakesBrowser;
    use FakesDemoMachine;
    use MakesWholeJournal;
    use ReachesConnectionService;
    use SealsProgram;

    /**
     * What the files of the artifacts are noted under.
     */
    private const array FILE_DISKS = ['artifacts', 'shared-copies', 'uploads'];

    private const string FILES = 'kept files';

    private const string CLOCK = 'snapshot time';

    /**
     * What Docker prints when it is asked for the room on its disk: 42 of 200 GB are free.
     */
    private const string FREE_DISK = "Filesystem 1024-blocks Used Available Capacity Mounted on\n"
        ."/dev/vda1 209715200 165675008 44040192 79% /files\n";

    /**
     * What the played secrets hold is noted under, beside the records, as they go with the test that made them.
     */
    private const string SECRETS = 'secrets';

    /**
     * Whether filling the database failed in this run, so the other tests do not try it again.
     */
    private static bool $hasFailed = false;

    /**
     * Fills the database when it is empty, and then starts anew, as filling it leaves its marks on the application.
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $database = new FullDatabase($this->app);

        if ($database->isFilled()) {
            $this->recordIds = $database->recordIds();

            $this->enterJournal();

            return;
        }

        if (self::$hasFailed) {
            $this->fail('The database could not be filled: see the first test.');
        }

        self::$hasFailed = true;

        $this->fillJournal();

        self::$hasFailed = false;

        $secrets = $this->app->make(SecretStorage::class)->kept();

        $files = array_map(self::filesOn(...), self::FILE_DISKS);
        $this->recordIds[self::FILES] = json_encode(array_combine(self::FILE_DISKS, $files), JSON_THROW_ON_ERROR);
        $this->recordIds[self::CLOCK] = now()->toIso8601String();
        $this->recordIds[self::SECRETS] = json_encode($secrets, JSON_THROW_ON_ERROR);

        $database->markFilled($this->recordIds);

        $pdo = DB::connection()->getPdo();

        // The transaction around the test is ended for good, and another one takes its place for what ends the test.
        $pdo->commit();

        $pdo->beginTransaction();

        $this->tearDown();

        $this->setUp();
    }

    /**
     * Signs in the owner everything was made for, with Docker and the secrets played as when it was made. What a call
     * leaves to a worker is done at once.
     */
    private function enterJournal(): void
    {
        $user = User::query()->findOrFail($this->recordIds[self::VIEWER]);

        config([
            'app.env' => 'local',
            'artifacts.play_port' => '54710',
            'projects.host_folder' => '/Users/someone/projects',
            'journal.accounts.root' => storage_path('framework/testing/accounts'),
            'projects.transfers_folder' => storage_path('framework/testing/transfers'),
        ]);

        $kept = json_decode($this->recordIds[self::SECRETS], true, flags: JSON_THROW_ON_ERROR);

        $this->app->instance(SecretStorage::class, new FakeSecretStorage($kept));

        $this->fakeGithub();
        $this->reachWeather();
        Http::fake(['connections:54714/*' => Http::response('', 204)]);
        $this->travelTo($this->recordIds[self::CLOCK]);
        $this->keepSnapshotFiles();

        $this->app->bind(DockerService::class, static function (): SeenDocker {
            $docker = new SeenDocker();

            $docker->output = self::FREE_DISK;

            return $docker;
        });

        $this->app->instance(LockedFileSource::class, new SeenFileSource());

        $this->installShownExtension();

        Queue::swap(Queue::getFacadeRoot()->queue);

        // An image is built, and the program of an agent or of a sign-in runs, outside the journal; the jobs for those
        // try again until it is there. Everything else a call leaves to a worker is done within it.
        Queue::fake([
            ...ExtensionJobs::OUTSIDE,
            EraseShareSecret::class,
            FetchExtension::class,
            InstallBrowserImage::class,
            RunDashboardTool::class,
            RunAccountLogin::class,
            RunPluginCheck::class,
        ]);

        $this->keepFiles();

        $this->actingAs($user);
        $this->current()->actAs($user);
    }

    /**
     * Lets a call find both GitHub and the weather service, and answers what is sent to the last.
     */
    private function reachWeather(): void
    {
        $this->app->instance(DnsHostResolver::class, new NamedHostResolver([
            'api.github.com' => [self::GITHUB_ADDRESS],
            'api.weather.example' => ['93.184.215.14'],
        ]));

        Http::fake(['api.weather.example/*' => Http::response(['made' => true])]);
    }

    /**
     * Restores the files of the records kept in the database snapshot.
     */
    private function keepSnapshotFiles(): void
    {
        $files = json_decode($this->recordIds[self::FILES], true, flags: JSON_THROW_ON_ERROR);

        foreach (self::FILE_DISKS as $name) {
            $disk = Storage::fake($name);

            foreach ($files[$name] as $path => $content) {
                $disk->put($path, base64_decode($content));
            }
        }
    }

    /**
     * The files of one snapshot disk as text, by their paths.
     *
     * @return array<string, string>
     */
    private static function filesOn(string $name): array
    {
        $disk = Storage::disk($name);
        $paths = $disk->allFiles();

        return array_combine(
            $paths,
            array_map(static fn (string $path): string => base64_encode((string) $disk->get($path)), $paths),
        );
    }

    /**
     * Has the journal hold the extension of the pages, with a domain that goes off and on with it.
     */
    private function installShownExtension(): void
    {
        $extension = Extension::query()->findOrFail($this->recordIds['settings/extensions/{extension}']);
        $key = Str::afterLast($extension->package, '/');

        $this->installsList(
            [$key => $extension->versions()->firstOrFail()->asResource()],
            domains: [$key => [ScriptsDomain::class]],
        );
    }

    /**
     * Puts back the files of the uploads a call can name, as a call that takes one away leaves its record.
     */
    protected function keepFiles(): void
    {
        $this->keepFile($this->recordIds['files/{upload}']);
        $this->keepFile($this->recordIds['chats/{inbox}/uploads/{upload}']);
        $this->keepFile(json_decode($this->recordIds['input:uploads_update'], true)['upload']);
    }

    /**
     * Puts the file of the upload back, as the files of a test go with it while its record stays.
     */
    private function keepFile(string $uploadId): void
    {
        $inboxId = DB::table('uploads')->where('id', $uploadId)->value('inbox_id');
        $upload = Inbox::query()->findOrFail($inboxId)->getUpload($uploadId);

        Upload::disk()->put($upload->asResource()->storedPath, '# Notes');
    }

    /**
     * Sends what stands in the header of the caller from now on, or signs the user out for a visitor.
     */
    protected function callAs(Caller $caller): void
    {
        if ($caller !== Caller::User) {
            $this->signOut();
        }

        $token = match ($caller) {
            Caller::Run => self::RUN_TOKEN,
            Caller::Agent => self::AGENT_TOKEN,
            Caller::Folder => $this->recordIds[self::FOLDER_KEY],
            Caller::FolderAgents => $this->recordIds[self::FOLDER_AGENTS_KEY],
            default => '',
        };

        if ($token !== '') {
            $this->withToken($token);
        }
    }

    /**
     * Continues a protected request in the same browser session.
     */
    protected function answerPasswordQuestion(TestResponse $response): TestResponse
    {
        if ($response->headers->get('Journal-Password') !== 'needed') {
            return $response;
        }

        $this->openBrowser($this->app['session']->getId());

        return $this->confirmPassword($response);
    }

    /**
     * Prepares a running demo and the session that lets the proxy open it.
     */
    protected function prepareWalkedAddress(string $name): void
    {
        if (! in_array($name, ['POST demos/{slug}/ticket', 'POST demo-door/open'], true)) {
            return;
        }

        $demo = Demo::query()->where('slug', $this->recordIds['demos/{slug}'])->sole();
        $this->dispatch(new ReadyDemoRunCommand($demo->id, DemoRunData::new($demo->run_number)));

        if ($name === 'POST demo-door/open') {
            $session = $this->app['session']->driver();
            $session->setId(Str::random(40));
            $session->start();
            $session->put(Auth::guard('web')->getName(), $this->recordIds[self::VIEWER]);
            $session->save();

            $origin = config('app.url');
            $ticket = $this->dispatch(new IssueDemoTicketCommand($demo->id, $session->getId(), $origin));
            $this->noteInput($name, [
                'ticket' => $ticket,
                'origin' => $origin,
                'host' => DemoAddress::originOf($demo->host_name),
            ]);
        }
    }

    /**
     * The origin and browser headers needed by a request from an embedded page.
     *
     * @return array{string, array<string, string>}
     */
    protected function requestContext(string $name): array
    {
        $chrome = '"Chromium";v="153", "Google Chrome";v="153"';

        if (str_starts_with($name, 'POST share') || $name === 'POST chats/{inbox}/guest-links') {
            config(['app.url' => self::SHARED_ORIGIN]);

            if (in_array($name, ['POST share/issue', 'POST share/update'], true)) {
                $this->leaseShared();
            }

            return [self::SHARED_ORIGIN, []];
        }

        return match ($name) {
            'POST machines/service/reports' => $this->serviceReportContext(),
            'POST terminal/starts',
            'POST terminal/starts/{chat}' => ['', $this->machineHeader()],
            'POST play' => [self::DOOR, [
                'Origin' => self::JOURNAL,
                'Sec-CH-UA' => $chrome,
                'Sec-Fetch-Dest' => 'iframe',
                'Sec-Fetch-Site' => 'cross-site',
            ]],
            'POST play/screen' => [self::DOOR, [
                'Origin' => self::DOOR,
                'Sec-Fetch-Dest' => 'iframe',
            ]],
            'GET play/probe/{probe}' => [self::DOOR, []],
            'POST artifacts/{artifact}/play',
            'POST artifacts/{artifact}/play/follow' => [self::JOURNAL, ['Sec-CH-UA' => $chrome]],
            default => ['', []],
        };
    }

    /**
     * Prepares the records and external services a tool needs when it is called.
     */
    protected function prepareWalkedTool(string $name): void
    {
        if ($name === 'dock_items_close') {
            $inbox = new Some($this->recordIds['chats/{inbox}']);
            $shown = $this->domain(UserChats::class)->shownFor($this->recordIds[self::AGENT_ACTOR], $inbox);
            $record = 'note:'.$this->note();
            $data = CreateDockItemData::new($record);
            $this->dispatch(new CreateDockItemCommand($shown->get(), $data));
            $this->noteInput($name, ['record' => $record]);
        }

        if (in_array($name, ['processes_stop', 'processes_update'], true)) {
            $this->prepareProcessCaller($name);
        }

        if ($name === 'demos_create') {
            $this->prepareDemoCaller();
        }

        if ($name === 'plugin_releases_create') {
            $this->useImportFolders();
            $this->importFolder('9.0.0');
            $root = $this->importsRoot;
            $this->beforeApplicationDestroyed(static fn (): bool => File::deleteDirectory($root));
        }
    }

    /**
     * Has both machines check in before the agent is moved.
     */
    protected function prepareWalkedAction(string $name): void
    {
        if ($name !== 'MoveMachineAgentCommand') {
            return;
        }

        $report = $this->machineReading(str_repeat('a', 32));
        $state = MachineStateData::validateAndCreate($report);

        foreach (['machine move source', 'machine move destination'] as $entry) {
            $id = $this->recordIds[$entry];
            $key = $this->machineKey($id);
            $this->dispatch(new RecordMachineReportCommand($id, $key, $state));
        }
    }

    /**
     * Restores the terminal machine's presence after the previous call emptied the cache.
     */
    protected function prepareWalkedActionCall(string $name): void
    {
        if ($name === 'ContinueTerminalChatHeadlessCommand') {
            $digest = TerminalSecret::digestOf(self::MARK);
            $this->domain(MachinePresence::class)->note($digest);
        }
    }

    /**
     * Starts a process in the run that calls the tools.
     */
    private function prepareProcessCaller(string $name): void
    {
        $run = DriverRun::query()->issuedToken(self::AGENT_TOKEN)->sole();
        $this->app->make(CurrentRun::class)->enter($run->asResource());

        $launcher = $this->mockLauncher();
        $launcher->shouldReceive('start')->andReturnTrue();
        $this->app->bind(ProcessLauncher::class, static fn (): ProcessLauncher => $launcher);

        $data = CreateBackgroundProcessData::new('List files', 'ls');
        $command = new CreateBackgroundProcessCommand($data);
        $process = $this->asActor($run->actor_id, fn () => $this->dispatch($command));
        $values = ['process' => $process->id];

        if ($name === 'processes_update') {
            $values['type'] = 'server';
        }

        $this->noteInput($name, $values);
    }

    /**
     * Gives the calling agent a ready folder of a project and a test demo runtime.
     */
    private function prepareDemoCaller(): void
    {
        config(['projects.docker_root' => storage_path('framework/testing/project-docker')]);

        $agent = $this->app->make(ActorResolver::class)->actorOf($this->recordIds[self::AGENT_ACTOR]);
        $profile = $this->profile();
        $this->dispatch(new AddProfileAgentCommand($profile->id, $agent->actorId()));

        $project = $this->readyProject('/projects/demo');
        $data = CreateProjectCheckoutData::fromFolderMode(FolderMode::ProjectFolder);
        $command = new CreateProjectCheckoutCommand($project->id, $data);
        $created = $this->asActor($agent, fn () => $this->dispatch($command));
        $checkout = Project::query()->findOrFail($project->id)->getCheckout($created->id);
        $commit = str_repeat('a', 40);
        $this->confirmCheckout($checkout, PreparedCheckoutData::from(['commit' => $commit, 'branch' => 'main']));

        Bus::fake([StartDemoRun::class, InstallDemoRuntime::class]);
        $this->fakeDemoMachine();

        $contracts = [DockerService::class, ShortLivedContainerRunner::class, DiskSpaceReader::class, CommitExporter::class];

        foreach ($contracts as $contract) {
            $fake = $this->app->make($contract);
            $this->app->bind($contract, static fn () => $fake);
        }

        $this->noteInput('demos_create', [
            'project' => $project->id,
            'commit' => $commit,
            'name' => 'Weekend shop',
            'file' => 'Dockerfile',
            'service' => 'web',
            'port' => 8080,
        ]);
    }

    /**
     * Restores the installed test browser after the previous call emptied the cache.
     */
    protected function prepareWalkedToolCall(string $name): void
    {
        if ($name === 'screenshots_create') {
            $this->fakeBrowser();
            $docker = $this->app->make(DockerService::class);
            $containers = $this->app->make(ShortLivedContainerRunner::class);
            $this->app->bind(DockerService::class, static fn (): DockerService => $docker);
            $this->app->bind(
                ShortLivedContainerRunner::class,
                static fn (): ShortLivedContainerRunner => $containers,
            );
        }
    }

    /**
     * Uses the test connection service's own key to send a report.
     *
     * @return array{string, array<string, string>}
     */
    private function serviceReportContext(): array
    {
        $this->reachConnectionService();

        return ['', ['Authorization' => "Bearer {$this->toJournal}"]];
    }

    /**
     * {@inheritDoc}
     *
     * The migrations of the full database run only when it is made, and not once for each process.
     */
    #[Override]
    protected function refreshTestDatabase(): void
    {
        new FullDatabase($this->app)->open();

        $this->beginDatabaseTransaction();
    }
}
