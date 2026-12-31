<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Http;

use App\Engine\Shell\Contracts\ShellSegmentWriter;
use Domain\Core\Agents\Events\AgentNoticeHeld;
use Domain\Core\Agents\Tests\Support\AgentAssertableJournal;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Plugins\Dto\PendingCopy;
use Domain\Plugins\Http\Controllers\ReceiveCopyFilesController;
use Domain\Plugins\Jobs\RunCopiedTool;
use Domain\Plugins\Support\CopyRequests;
use Domain\Plugins\Support\ReceivedFileDisk;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReceiveCopyFilesController::class)]
final class ReceiveCopyFilesControllerTest extends EngineTestCase
{
    use SeedsAccounts;

    private const string PROCESS = '01j0000000000000000000pr0c';

    private const string PLUGIN = '01j0000000000000000000p1ug';

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->withExceptionHandling();

        $this->app->make(ShellSegmentWriter::class)
            ->registerProcess($this->actor()->actorId(), self::PROCESS, 'send', 'its-key');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->app->make(ReceivedFileDisk::class)->forget(self::PROCESS);

        parent::tearDown();
    }

    public function test_the_files_a_call_waits_for_are_kept_and_the_tool_is_run(): void
    {
        Queue::fake([RunCopiedTool::class]);

        $call = new PendingCopy(self::PLUGIN, self::PLUGIN, 'words_look', [], self::PLUGIN);

        $this->app->make(CopyRequests::class)->keep(self::PROCESS, $call);

        $this->send('its-key')->assertNoContent();

        $this->assertTrue($this->app->make(ReceivedFileDisk::class)->has(self::PROCESS));
        Queue::assertPushed(RunCopiedTool::class);
    }

    public function test_files_nobody_waits_for_or_sent_with_another_key_are_refused(): void
    {
        Queue::fake([RunCopiedTool::class]);

        $this->assertFalse($this->send('its-key')->isSuccessful());
        $this->assertFalse($this->send('another-key')->isSuccessful());

        Queue::assertNothingPushed();
    }

    public function test_too_many_files_are_refused_and_the_agent_is_told_why(): void
    {
        $agent = $this->agentActor();
        $call = new PendingCopy(self::PLUGIN, self::PLUGIN, 'words_look', [], $agent->actorId());

        $this->app->make(CopyRequests::class)->keep(self::PROCESS, $call);

        $files = str_repeat('x', ReceivedFileDisk::BYTES_LIMIT + 1);

        $this->journal->dispatched([
            fn () => $this->send('its-key', $files)->assertStatus(Response::HTTP_REQUEST_ENTITY_TOO_LARGE),
        ], static function (AgentAssertableJournal $journal) use ($agent): void {
            $journal->assertAgentWasTold($agent);

            $journal->assertRaised(
                AgentNoticeHeld::class,
                static fn (AgentNoticeHeld $notice): bool => $notice->text === __('plugins.prompts.copy.too_large'),
            );
        });
    }

    /**
     * What the address answers to the files sent with the key.
     */
    private function send(string $key, string $files = 'the files'): TestResponse
    {
        return $this->call('POST', route('plugins.copies.files', [self::PLUGIN, self::PROCESS]), server: [
            'PHP_AUTH_USER' => self::PROCESS,
            'PHP_AUTH_PW' => $key,
            'CONTENT_TYPE' => 'application/octet-stream',
            'HTTP_ACCEPT' => 'application/json',
        ], content: $files);
    }
}
