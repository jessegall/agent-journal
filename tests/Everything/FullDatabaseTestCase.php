<?php

declare(strict_types=1);

namespace Tests\Everything;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Accounts\Jobs\WatchAccountLogin;
use App\Engine\Sessions\Jobs\PrepareProviderImage;
use App\Models\User;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Upload;
use Domain\Toolkits\Jobs\ObserveToolkitTarget;
use Domain\Toolkits\Jobs\RunToolkitBuild;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Drivers\SeenDocker;
use Tests\Everything\Calls\Caller;
use Tests\Everything\Database\FullDatabase;
use Tests\Everything\Database\MakesWholeJournal;
use Tests\PageSwitches\PageTestCase;

/**
 * The base of every test that works in a journal full of records. The first one of a run fills the database when nobody
 * did yet; every test takes back what it changed.
 */
abstract class FullDatabaseTestCase extends PageTestCase
{
    use MakesWholeJournal;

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

        config(['app.env' => 'local', 'projects.host_folder' => '/Users/someone/projects']);

        $this->fakeSecrets();
        $this->setUpSeedsIntegrations();
        $this->fakeGithub();

        $this->app->bind(DockerService::class, SeenDocker::class);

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

        $this->keepFile($this->recordIds['files/{upload}']);
        $this->keepFile($this->recordIds['chats/{inbox}/uploads/{upload}']);

        $this->actingAs($user);
        $this->current()->actAs($user);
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
