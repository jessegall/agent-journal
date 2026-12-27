<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Codex\ExecDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\RecordAgentSession\RecordAgentSessionCommand;
use App\Engine\Sessions\Models\AgentSession;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\Actions\ReaderActionAddress;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RecordAgentSessionCommand::class)]
final class RecordAgentSessionTest extends EngineTestCase
{
    public function test_the_session_is_kept_for_the_agent_on_the_driver_with_the_image_its_open_run_ran_on(): void
    {
        $actor = $this->actor();

        $this->recordSession($actor, StreamJsonDriver::class, 'session-one', new Some($this->receipt()));

        $session = AgentSession::query()->firstOrFail();

        $this->assertSame([$actor->actorId(), StreamJsonDriver::class, 'session-one', 1], [
            $session->actor_id,
            $session->driver,
            $session->provider_session_id,
            $session->version,
        ]);

        $this->assertSame($this->receipt()->toArray(), $session->driver_image->get()->toArray());
    }

    public function test_a_newer_session_of_the_same_agent_and_driver_replaces_the_older_one_one_version_up(): void
    {
        $actor = $this->actor();

        $this->recordSession($actor, StreamJsonDriver::class, 'session-one', None::create());
        $this->recordSession($actor, StreamJsonDriver::class, 'session-two', None::create());

        $sessions = AgentSession::query()->get();

        $this->assertSame(['session-two'], $sessions->pluck('provider_session_id')->all());
        $this->assertSame([2], $sessions->pluck('version')->all());
    }

    public function test_an_ended_run_another_actor_s_run_or_another_driver_s_run_gives_no_receipt(): void
    {
        $actor = $this->actor();
        $other = $this->newActor();
        $runId = $this->runWith($actor, StreamJsonDriver::class);

        $this->dispatch(new EndDriverRunCommand($runId));
        $this->dispatch(
            new RecordAgentSessionCommand(
                $actor->actorId(),
                StreamJsonDriver::class,
                'after-end',
                $runId,
                $this->accountId(),
            ),
        );

        $this->assertTrue(AgentSession::query()->firstOrFail()->driver_image->isEmpty());

        $othersRun = $this->runWith($other, StreamJsonDriver::class);
        $codexRun = $this->runWith($actor, ExecDriver::class);

        $this->assertTrue(
            DriverRun::query()->findOrFail($othersRun)->imageForSession($actor, StreamJsonDriver::class)->isEmpty(),
        );
        $this->assertTrue(
            DriverRun::query()->findOrFail($codexRun)->imageForSession($actor, StreamJsonDriver::class)->isEmpty(),
        );
    }

    public function test_neither_command_is_found_by_its_name_from_a_page(): void
    {
        $this->actor();

        foreach ([RecordAgentSessionCommand::class, CreateDriverRunCommand::class] as $command) {
            $this->withExceptionHandling()->post(ReaderActionAddress::of($command, 'nothing'))->assertNotFound();
        }
    }

    /**
     * An open run of the actor on the driver, with the receipt.
     *
     * @param  Actor  $actor
     * @param  class-string<Driver>  $driver
     * @return string
     */
    private function runWith(Actor $actor, string $driver): string
    {
        $command = new CreateDriverRunCommand($actor->actorId(), 'session', DriverRun::hashOf(Str::random()), $driver, workingFolder: None::create(), driverImage: new Some($this->receipt()));

        return $this->dispatch($command)->id;
    }

    /**
     * The receipt of an image a run ran on.
     */
    private function receipt(): DriverImageData
    {
        return DriverImageData::from([
            'providerDigest' => 'provider-1',
            'machine' => 'machine-1',
            'platform' => 'linux/arm64',
            'imageDigest' => 'sha256:d9e8',
        ]);
    }
}
