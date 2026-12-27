<?php

declare(strict_types=1);

namespace Domain\Books\Tests\Support;

use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use Domain\Books\Support\BookProjectFinder;
use Domain\Projects\Commands\EndProjectCheckout\EndProjectCheckoutCommand;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Tests\Support\SeedsNativeHosts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BookProjectFinder::class)]
final class BookProjectFinderTest extends EngineTestCase
{
    use SeedsNativeHosts;

    public function test_an_agent_at_work_or_at_rest_is_in_the_project_of_its_folder(): void
    {
        [$agent, $checkout] = $this->hostWithCheckout();

        $this->assertSame($checkout->project_id, $this->projectOf($agent->actorId));

        $runId = $this->mountedRunOf($agent, 'claude');

        $this->assertSame($checkout->project_id, $this->projectOf($agent->actorId));

        $this->dispatch(new EndDriverRunCommand($runId));

        $this->assertSame($checkout->project_id, $this->projectOf($agent->actorId));
    }

    public function test_an_agent_without_a_folder_is_in_the_project_of_its_last_run(): void
    {
        [$agent, $checkout] = $this->hostWithCheckout();

        $this->dispatch(new EndDriverRunCommand($this->mountedRunOf($agent, 'claude')));

        $this->asActor(
            $agent,
            fn () => $this->dispatch(new EndProjectCheckoutCommand($checkout->project_id, $checkout->id)),
        );

        $this->assertSame($checkout->project_id, $this->projectOf($agent->actorId));
    }

    public function test_an_agent_that_never_had_a_project_is_in_none(): void
    {
        $this->actor();

        $this->assertNull($this->projectOf($this->host()->actorId));
    }

    /**
     * The id of the project the agent is in.
     */
    private function projectOf(string $actorId): string|null
    {
        return $this->app->make(BookProjectFinder::class)->ofWork($actorId)
            ->map(static fn (ProjectContract $project): string => $project->id)
            ->getOrElse(null);
    }
}
