<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Jobs;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Shell\Segments\ShellSegmentCache;
use Domain\Core\Agents\Events\AgentNoticeHeld;
use Domain\Core\Agents\Tests\Support\AgentAssertableJournal;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Plugins\Dto\PendingCopy;
use Domain\Plugins\Jobs\LookForCopy;
use Domain\Plugins\Support\CopyRequests;
use Domain\Plugins\Support\ReceivedFileDisk;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(LookForCopy::class)]
final class LookForCopyTest extends EngineTestCase
{
    use SeedsAccounts;

    private const string PLUGIN = '01j0000000000000000000p1ug';

    private const string PROCESS = '01j0000000000000000000pr0c';

    private Actor $agent;

    private LookForCopy $look;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeSecond();

        $this->agent = $this->agentActor();

        $call = new PendingCopy(self::PLUGIN, self::PLUGIN, 'words_look', [], $this->agent->actorId());

        $this->app->make(CopyRequests::class)->keep(self::PROCESS, $call);

        $this->segments()->registerProcess($this->agent->actorId(), self::PROCESS, 'send', 'its-key');

        $this->look = LookForCopy::afterCall(self::PROCESS);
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

    public function test_within_a_minute_the_agent_is_told_once_that_its_machine_never_started(): void
    {
        $this->travel(10)->seconds();
        $this->app->call([$this->look, 'handle']);

        $this->assertTrue($this->app->make(CopyRequests::class)->isAwaited(self::PROCESS));

        $this->assertToldAfter(30, 'not_started');
    }

    public function test_the_agent_is_told_once_that_its_machine_ended_without_sending(): void
    {
        $this->segments()->start(self::PROCESS, now()->getTimestamp());
        $this->segments()->stop(self::PROCESS, now()->getTimestamp(), 22);

        $this->assertToldAfter(40, 'not_sent');
    }

    public function test_a_machine_that_still_sends_is_looked_at_again_until_its_time_is_over(): void
    {
        Queue::fake([LookForCopy::class]);

        $this->segments()->start(self::PROCESS, now()->getTimestamp());

        $this->travel(40)->seconds();
        $this->app->call([$this->look, 'handle']);

        Queue::assertPushed(
            LookForCopy::class,
            fn (LookForCopy $next): bool => $next->calledAt->equalTo($this->look->calledAt)
                && $next->dueAt->equalTo(now()->addSeconds(15)),
        );

        $this->assertToldAfter(260, 'not_sent');
    }

    public function test_nothing_is_said_once_the_files_are_here(): void
    {
        $body = fopen('php://memory', 'rb');

        $this->app->make(ReceivedFileDisk::class)->keep(self::PROCESS, $body);

        $this->travel(60)->seconds();

        $this->journal->dispatched([$this->look], function (AgentAssertableJournal $journal): void {
            $journal->assertAgentWasTold($this->agent, 0);
        });
    }

    /**
     * Asserts that two looks after the seconds give the agent the reason once.
     */
    private function assertToldAfter(int $seconds, string $reason): void
    {
        $this->travel($seconds)->seconds();

        $look = fn () => $this->app->call([$this->look, 'handle']);

        $this->journal->dispatched(
            [$look, $look],
            function (AgentAssertableJournal $journal) use ($reason): void {
                $journal->assertAgentWasTold($this->agent);

                $journal->assertRaised(
                    AgentNoticeHeld::class,
                    static fn (AgentNoticeHeld $notice): bool => $notice->text === __("plugins.prompts.copy.{$reason}"),
                );
            },
        );
    }

    /**
     * The segments the machine reports on.
     */
    private function segments(): ShellSegmentCache
    {
        return $this->app->make(ShellSegmentCache::class);
    }
}
