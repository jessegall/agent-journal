<?php

declare(strict_types=1);

namespace Tests\Machinery\Hosts;

use App\Agents\Commands\StartAgent\StartAgentCommand;
use App\Agents\Drivers\DefaultDrivers;
use App\Agents\Drivers\Enums\DriverSourceType;
use App\Agents\Drivers\Enums\DriverType;
use App\Agents\Enums\ConversationModeType;
use App\Agents\Values\SelectionSource;
use App\Bus\Contracts\CommandBus;
use App\Events\Sessions\AgentImageRefused;
use App\Listeners\RecordLocalAgentImage;
use App\Sessions\Enums\StartOriginType;
use App\Sessions\Values\StartPolicy;
use App\Support\ActorReference;
use App\Values\ModelSelection;
use App\Values\SelectedDriver;
use App\Values\StartRequest;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;
use Mockery;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\TestCase;

/**
 * In local development a start refused for an unverified image is healed when the local build's archive holds exactly
 * that image: it is recorded and the start runs again under a new request; an image the archive does not hold, or a
 * journal that is not local, stays refused.
 */
#[TestsMachinery(RecordLocalAgentImage::class)]
final class RecordLocalAgentImageTest extends TestCase
{
    private const string IMAGE = 'sha256:2c589b9c0f70924e3ea8824856caaef693b76db820ae955c831234499acac6c7';

    public function test_a_refused_image_the_archive_holds_is_recorded_and_started_again(): void
    {
        config(['app.env' => 'local']);
        Process::fake([
            '*read_archive_digest*' => Process::result(self::IMAGE."\n"),
            '*record_archive*' => Process::result(''),
        ]);
        $bus = Mockery::mock(CommandBus::class);
        $bus->shouldReceive('run')
            ->once()
            ->withArgs(fn (StartAgentCommand $start) => $start->request->requestId !== 'refused-request'
                && $start->request->agentId === 'agent-1');
        $this->app->instance(CommandBus::class, $bus);

        $this->app->make(RecordLocalAgentImage::class)->handle($this->refused(self::IMAGE));

        Process::assertRan(fn (PendingProcess $process) => $this->records($process));
    }

    public function test_an_image_the_archive_does_not_hold_stays_refused(): void
    {
        config(['app.env' => 'local']);
        Process::fake(['*read_archive_digest*' => Process::result("sha256:another\n")]);
        $bus = Mockery::mock(CommandBus::class);
        $bus->shouldNotReceive('run');
        $this->app->instance(CommandBus::class, $bus);

        $this->app->make(RecordLocalAgentImage::class)->handle($this->refused(self::IMAGE));

        Process::assertNotRan(fn (PendingProcess $process) => $this->records($process));
    }

    public function test_a_journal_that_is_not_local_changes_nothing(): void
    {
        config(['app.env' => 'production']);
        Process::fake();

        $this->app->make(RecordLocalAgentImage::class)->handle($this->refused(self::IMAGE));

        Process::assertNothingRan();
    }

    private function records(PendingProcess $process): bool
    {
        return str_contains(implode(' ', (array) $process->command), 'record_archive');
    }

    private function refused(string $image): AgentImageRefused
    {
        return new AgentImageRefused($image, new StartRequest(
            'refused-request',
            'agent-1',
            new SelectedDriver(
                DefaultDrivers::CLAUDE_CODE,
                'claude-opus-5-5',
                'medium',
                ModelSelection::named('claude-opus-5-5'),
                new SelectionSource(DriverSourceType::Profile, 'main-agent', 1),
            ),
            StartOriginType::MainStart,
            null,
            null,
            ConversationModeType::New,
            null,
            StartPolicy::mainInContainer($image),
            DriverType::Headless,
        ), ActorReference::forUser('01JOWNER000000000000000001'));
    }
}
