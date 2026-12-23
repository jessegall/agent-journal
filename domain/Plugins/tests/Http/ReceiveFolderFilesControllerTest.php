<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Http;

use App\Engine\Options\None;
use App\Engine\Shell\Contracts\ShellSegmentWriter;
use App\Models\User;
use Domain\Plugins\Commands\StartPluginCheck\StartPluginCheckCommand;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Enums\SnapshotResult;
use Domain\Plugins\Http\Controllers\ReceiveFolderFilesController;
use Domain\Plugins\Jobs\RunPluginCheck;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Support\FolderRequestStore;
use Domain\Plugins\Support\ReceivedFileStore;
use Domain\Plugins\Tests\Support\SeedsImportedReleases;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Override;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ReceiveFolderFilesController::class)]
final class ReceiveFolderFilesControllerTest extends EngineTestCase
{
    use SeedsImportedReleases;

    private const string PROJECT = '01JPROJECTAAAAAAAAAAAAAAAA';

    private const string PROCESS = '01jprocessaaaaaaaaaaaaaaaa';

    private User $owner;

    private PluginCheckRun $run;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();

        $this->actor();
        $this->owner = $this->journalOwner();
        $this->useImportedReleases($this->owner->actorId());

        config(['plugins.received_folder' => "{$this->importsRoot}/received"]);

        $release = $this->approvedImport($this->owner, '1.0.0', ['project.read', 'checks.run']);

        $this->switchedOnIn($this->owner, $release, self::PROJECT, new None());

        $started = $this->asActor($this->owner, fn () => $this->dispatch(
            new StartPluginCheckCommand($release->pluginId, self::PROJECT),
        ));

        $this->run = $this->storedRun($release->pluginId, $started->id);

        $this->app->make(ShellSegmentWriter::class)
            ->registerProcess($this->owner->actorId(), self::PROCESS, 'send', 'its-key');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->forgetImportedReleases();

        parent::tearDown();
    }

    public function test_the_process_that_was_asked_sends_the_files_of_its_run_once(): void
    {
        $received = $this->app->make(ReceivedFileStore::class);

        $this->send('its-key')->assertForbidden();

        $this->app->make(FolderRequestStore::class)->open($this->run->id, self::PROCESS);

        $this->send('another-key')->assertUnauthorized();
        $this->send('its-key')->assertNoContent();

        $this->assertTrue($received->has($this->run->id));
        $this->assertStringEqualsFile($received->folderOf($this->run->id).'/'.ReceivedFileStore::ARCHIVE, 'the files');
        Queue::assertPushed(RunPluginCheck::class, 2);

        $this->send('its-key')->assertForbidden();
    }

    public function test_files_for_a_run_another_process_was_asked_for_are_refused(): void
    {
        $this->app->make(FolderRequestStore::class)->open($this->run->id, '01janotherprocessaaaaaaaaa');

        $this->send('its-key')->assertForbidden();

        $this->assertFalse($this->app->make(ReceivedFileStore::class)->has($this->run->id));
    }

    public function test_a_body_over_the_limit_is_refused_and_ends_the_run_with_the_reason(): void
    {
        $this->app->make(FolderRequestStore::class)->open($this->run->id, self::PROCESS);

        $this->send('its-key', str_repeat('x', ReceivedFileStore::BYTES_LIMIT + 1))
            ->assertStatus(Response::HTTP_REQUEST_ENTITY_TOO_LARGE);

        $ended = $this->storedRun($this->run->plugin_id, $this->run->id);

        $this->assertSame(CheckRunState::Failed, $ended->state);
        $this->assertSame(SnapshotResult::TooLarge->value, $ended->reason);
        $this->assertFalse($this->app->make(ReceivedFileStore::class)->has($this->run->id));
    }

    /**
     * The check run as it is now.
     */
    private function storedRun(string $pluginId, string $runId): PluginCheckRun
    {
        return Plugin::query()->findOrFail($pluginId)->checkRuns()->findOrFail($runId);
    }

    /**
     * Sends the body for the run as the process does, with the key.
     */
    private function send(string $key, string $body = 'the files'): TestResponse
    {
        $this->withExceptionHandling();

        return $this->call('POST', route('plugins.checks.files', [$this->run->plugin_id, $this->run->id]), server: [
            'PHP_AUTH_USER' => self::PROCESS,
            'PHP_AUTH_PW' => $key,
            'CONTENT_TYPE' => 'application/octet-stream',
            'HTTP_ACCEPT' => 'application/json',
        ], content: $body);
    }
}
