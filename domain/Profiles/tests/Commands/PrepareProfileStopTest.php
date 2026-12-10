<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Deprecated\Processes\Dtos\StopPreparationRequest;
use App\Deprecated\Sessions\Support\StartProfileKey;
use App\Deprecated\States\Dtos\WorkReference;
use Domain\Profiles\Commands\PrepareProfileStop\PrepareProfileStopCommand;
use Domain\Scripts\Enums\ScriptRunStatus;
use Domain\Scripts\Models\ScriptRun;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Fixtures\Profiles\TestProposal;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A stop of a session on a profile with a STOP script starts one run for the stop and suspends it while the workspace
 * is not read yet; the same stop prepared again continues that run and starts no second one.
 */
#[TestsCommand(PrepareProfileStopCommand::class)]
final class PrepareProfileStopTest extends TestCase
{
    use RefreshHookDatabase;

    private const string STOP_SCRIPT = "ON STOP\nYIELD \"Check again.\"\nEND";

    protected function setUp(): void
    {
        parent::setUp();

        $profile = StartProfileKey::fromString('scripted-writer');
        $proposal = TestProposal::of(TestProposal::profile('scripted-writer'));
        $this->journal->owner()->installProfiles();
        $this->journal->actAs('Owner')->savedProfileScript($profile, self::STOP_SCRIPT);
        $this->journal->activatedSavedProfile($proposal, 'scripted-writer=1');
        $this->journal->idleAgent('Scribe', 'scripted-writer')->startSession('Scribe', 'Scribe');
    }

    public function test_a_stop_starts_one_run_and_suspends_it_until_the_workspace_is_read(): void
    {
        $run = $this->journal->run(new PrepareProfileStopCommand($this->request('stop-1')))->get();

        $this->assertSame(ScriptRunStatus::Suspended, ScriptRun::query()->acrossActors()->sole()->status);
        $this->assertSame(ScriptRun::query()->acrossActors()->sole()->id, $run->id);
    }

    public function test_the_same_stop_prepared_again_continues_its_run(): void
    {
        $this->journal->run(new PrepareProfileStopCommand($this->request('stop-1')));
        $this->journal->run(new PrepareProfileStopCommand($this->request('stop-1')));

        $this->assertSame(1, ScriptRun::query()->acrossActors()->count());
    }

    private function request(string $hookId): StopPreparationRequest
    {
        $session = $this->journal->sessionCalled('Scribe');
        $policy = $session->frozen_policy->get();

        return new StopPreparationRequest(
            $session->target->actorReference(),
            WorkReference::free('own-work'),
            StartProfileKey::fromString('scripted-writer'),
            $policy->startRevision,
            $policy->access,
            $hookId,
        );
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
