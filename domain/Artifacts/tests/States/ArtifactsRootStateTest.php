<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\States\Commands\ListenEvent\ListenEventCommand;
use Domain\Artifacts\Events\ArtifactScreensMade;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\States\ArtifactsRootState;
use Domain\Artifacts\Support\ScreensReport;
use Domain\Artifacts\Tests\Support\PublishesArtifacts;
use Domain\Core\Agents\Events\AgentNoticeHeld;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ArtifactsRootState::class)]
final class ArtifactsRootStateTest extends EngineTestCase
{
    use PublishesArtifacts;
    use SeedsAccounts;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');

        $this->actor();
    }

    public function test_an_agent_is_told_once_what_a_publish_does_not_show_in_a_short_notice(): void
    {
        Queue::fake([StartWithNotice::class]);

        $agent = $this->agentActor();
        $id = $this->artifactOf($agent)->id;

        $screens = array_map(static fn (int $at): array => [
            'path' => "screens/s{$at}.html",
            'text' => "<link><img><x{$at}></x{$at}>",
        ], range(1, 12));

        $names = array_map(static fn (int $at): string => 's'.$at, range(1, 12));

        $this->recordEvents();
        $this->publish($agent, $id, 0, [$this->index(...$names), ...$screens]);
        $this->assertRaised(ArtifactScreensMade::class);
        $this->tell($agent, $id);

        $this->assertRaised(AgentNoticeHeld::class);
        $this->assertLessThanOrEqual(240, mb_strlen($this->noticeOf($agent, $id)));
    }

    public function test_nothing_is_said_of_screens_that_show_all(): void
    {
        Queue::fake([StartWithNotice::class]);

        $agent = $this->agentActor();
        $id = $this->artifactOf($agent)->id;

        $this->publish($agent, $id, 0, [
            $this->index('home'),
            [
                'path' => 'screens/home.html',
                'text' => '<p>a</p>',
            ],
        ]);

        $this->recordEvents();
        $this->tell($agent, $id);

        $this->assertNotRaised(AgentNoticeHeld::class);
    }

    /**
     * @param  Actor  $agent
     * @param  string  $id
     * @return string
     */
    private function noticeOf(Actor $agent, string $id): string
    {
        $report = $this->app->make(ScreensReport::class);
        $event = $this->madeOf($agent, $id);

        return $report->noticeOf($event, $report->madeStandingOf($event))[0]->text();
    }

    /**
     * Gives the agent's state the event of the screens of the first version.
     */
    private function tell(Actor $agent, string $id): void
    {
        $this->dispatch(new ListenEventCommand($agent->actorId(), $this->madeOf($agent, $id)));
    }

    /**
     * @param  Actor  $agent
     * @param  string  $id
     * @return ArtifactScreensMade
     */
    private function madeOf(Actor $agent, string $id): ArtifactScreensMade
    {
        $artifact = Artifact::query()->findOrFail($id);
        $version = $artifact->versionNumbered(1)->get();

        $actorId = $agent->actorId();

        return new ArtifactScreensMade(
            $id,
            $artifact->number,
            $actorId,
            $actorId,
            $version->id,
            1,
            1,
        );
    }
}
