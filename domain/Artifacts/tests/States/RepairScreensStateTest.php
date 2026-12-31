<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\Some;
use App\Engine\Records\Events\RecordTransferred;
use App\Engine\Records\RecordReference;
use App\Engine\States\Commands\ListenEvent\ListenEventCommand;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use Domain\Artifacts\Commands\DeleteArtifact\DeleteArtifactCommand;
use Domain\Artifacts\Events\ArtifactLeftBroken;
use Domain\Artifacts\Events\ArtifactScreensMade;
use Domain\Artifacts\Jobs\MakeStillScreens;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\States\RepairScreensState;
use Domain\Artifacts\Tests\Support\PublishesBrokenScreens;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\Journal\AssertableJournal;

#[TestSubject(RepairScreensState::class)]
final class RepairScreensStateTest extends EngineTestCase
{
    use PublishesBrokenScreens;
    use SeedsAccounts;

    private Actor $agent;

    private string $artifactId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
        Queue::fake([StartWithNotice::class]);

        $this->actor();

        $this->agent = $this->agentActor();
        $this->artifactId = $this->artifactOf($this->agent)->id;
    }

    public function test_a_broken_screen_holds_the_stop_until_a_repaired_version_is_published(): void
    {
        $this->journal->dispatched([
            fn () => $this->publishScreen($this->agent, $this->artifactId, 0),
        ], function (AssertableJournal $journal): void {
            $refused = $this->stop();

            $this->assertSame(HookDecision::Deny, $refused->decision);
            $this->assertStringContainsString('loop (these ids lead back to each other: b, a)', $refused->reason->get());
            $this->assertStringContainsString("artifact:{$this->artifactId}", $refused->reason->get());
        });

        $this->journal->dispatched([
            fn () => $this->publishScreen($this->agent, $this->artifactId, 1, '<p>b</p>'),
        ], function (AssertableJournal $journal): void {
            $this->assertSame(HookDecision::Neutral, $this->stop()->decision);
        });
    }

    public function test_a_republish_of_another_screen_holds_the_stop_and_names_the_screen_once(): void
    {
        $this->publishScreen($this->agent, $this->artifactId, 0);
        $this->publishScreen($this->agent, $this->artifactId, 1, home: '<p>b</p>');

        $refused = $this->stop();

        $this->assertSame(HookDecision::Deny, $refused->decision);
        $this->assertSame(1, substr_count($refused->reason->get(), 'loop'));
    }

    public function test_an_agent_that_was_let_go_is_held_again_by_a_publish_that_changes_no_screen(): void
    {
        $this->publishScreen($this->agent, $this->artifactId, 0);

        foreach (range(1, 4) as $attempt) {
            $this->stop();
        }

        $this->journal->dispatched([
            fn () => $this->publishScreen($this->agent, $this->artifactId, 1),
        ], function (AssertableJournal $journal): void {
            $journal->assertRaised(ArtifactScreensMade::class, times: 1);
            $this->assertSame(HookDecision::Deny, $this->stop()->decision);
        });
    }

    public function test_a_repair_that_is_still_being_made_is_not_waited_for(): void
    {
        $this->publishScreen($this->agent, $this->artifactId, 0);

        Queue::fake([MakeStillScreens::class, StartWithNotice::class]);

        $this->publishScreen($this->agent, $this->artifactId, 1, '<p>b</p>');

        $this->assertSame(HookDecision::Neutral, $this->stop()->decision);
    }

    public function test_a_deleted_artifact_is_let_go(): void
    {
        $this->publishScreen($this->agent, $this->artifactId, 0);
        $this->asActor($this->agent, fn () => $this->dispatch(new DeleteArtifactCommand($this->artifactId)));

        $this->assertSame(HookDecision::Neutral, $this->stop()->decision);
    }

    public function test_an_artifact_handed_over_is_let_go(): void
    {
        $this->publishScreen($this->agent, $this->artifactId, 0);

        $record = RecordReference::to(Artifact::class, $this->artifactId)->toText();
        $event = new RecordTransferred('transfer', $record, $this->agent->actorId(), 'other');

        $this->dispatch(new ListenEventCommand($this->agent->actorId(), $event));

        $this->assertSame(HookDecision::Neutral, $this->stop()->decision);
    }

    public function test_after_three_refused_stops_the_agent_stops_and_the_screens_are_reported(): void
    {
        $this->publishScreen($this->agent, $this->artifactId, 0);

        $decisions = [$this->stop()->decision, $this->stop()->decision, $this->stop()->decision];

        $this->recordEvents();

        $decisions[] = $this->stop()->decision;

        $deny = HookDecision::Deny;

        $this->assertSame([$deny, $deny, $deny, HookDecision::Neutral], $decisions);
        $this->assertRaised(ArtifactLeftBroken::class);
    }

    public function test_the_agent_is_reminded_every_so_many_tool_uses_and_never_refused_a_tool(): void
    {
        $this->publishScreen($this->agent, $this->artifactId, 0);

        $reminded = [];

        foreach (range(1, 20) as $use) {
            if (str_contains($this->useTool()->context->getOrElse(''), "artifact:{$this->artifactId}")) {
                $reminded[] = $use;
            }
        }

        $this->assertSame([10, 20], $reminded);
    }

    /**
     * What the agent's stack answers as it wants to stop.
     */
    private function stop(): HookResponse
    {
        $call = new HookCall('Stop', [], ToolType::Other);

        return $this->dispatch(new ListenHookCommand($this->agent->actorId(), $call));
    }

    /**
     * What the agent's stack answers once it used a tool.
     */
    private function useTool(): HookResponse
    {
        $call = new HookCall('PostToolUse', [], ToolType::Write, ['src/Task.php'], toolName: new Some('Edit'));

        return $this->dispatch(new ListenHookCommand($this->agent->actorId(), $call));
    }
}
