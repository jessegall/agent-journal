<?php

declare(strict_types=1);

namespace Tests\Everything;

use App\Drivers\Contracts\LockedFileSource;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Accounts\Jobs\WatchAccountLogin;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Http\Contracts\DnsHostResolver;
use App\Engine\Secrets\Contracts\SecretStorage;
use App\Engine\Sessions\Jobs\PrepareProviderImage;
use App\Models\User;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Upload;
use Domain\Scripts\ScriptsDomain;
use Domain\Toolkits\Jobs\ObserveToolkitTarget;
use Domain\Toolkits\Jobs\RunToolkitBuild;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Override;
use Tests\Drivers\SeenDocker;
use Tests\Drivers\SeenFileSource;
use Tests\Everything\Calls\Caller;
use Tests\Everything\Database\FullDatabase;
use Tests\Everything\Database\MakesWholeJournal;
use Tests\PageSwitches\PageTestCase;
use Tests\Support\FakeSecretStorage;
use Tests\Support\NamedHostResolver;

/**
 * The base of every test that works in a journal full of records. The first one of a run fills the database when nobody
 * did yet; every test takes back what it changed.
 */
abstract class FullDatabaseTestCase extends PageTestCase
{
    use MakesWholeJournal;

    /**
     * What the files of the artifacts are noted under.
     */
    private const string ARTIFACTS = 'artifact files';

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
        $this->recordIds[self::ARTIFACTS] = json_encode(self::artifactFiles(), JSON_THROW_ON_ERROR);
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
            'projects.host_folder' => '/Users/someone/projects',
            'journal.accounts.root' => storage_path('framework/testing/accounts'),
            'projects.transfers_folder' => storage_path('framework/testing/transfers'),
        ]);

        $kept = json_decode($this->recordIds[self::SECRETS], true, flags: JSON_THROW_ON_ERROR);

        $this->app->instance(SecretStorage::class, new FakeSecretStorage($kept));
        $this->fakeGithub();
        $this->reachWeather();
        $this->keepArtifacts();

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
            ObserveToolkitTarget::class,
            PrepareProviderImage::class,
            ReplyToMessage::class,
            RunToolkitBuild::class,
            StartWithNotice::class,
            WatchAccountLogin::class,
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
     * Puts back the files of the artifacts, whose disk is emptied for each test.
     */
    private function keepArtifacts(): void
    {
        $disk = Storage::fake('artifacts');

        $files = json_decode($this->recordIds[self::ARTIFACTS], true, flags: JSON_THROW_ON_ERROR);

        foreach ($files as $path => $content) {
            $disk->put($path, base64_decode($content));
        }
    }

    /**
     * The files of the artifacts as text, by their paths.
     *
     * @return array<string, string>
     */
    private static function artifactFiles(): array
    {
        $disk = Storage::disk('artifacts');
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
