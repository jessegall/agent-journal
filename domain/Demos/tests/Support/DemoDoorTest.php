<?php

declare(strict_types=1);

namespace Domain\Demos\Tests\Support;

use App\Engine\Options\Some;
use Domain\Demos\Commands\IssueDemoTicket\IssueDemoTicketCommand;
use Domain\Demos\Commands\StopDemo\StopDemoCommand;
use Domain\Demos\Commands\TakeDemoTicket\TakeDemoTicketCommand;
use Domain\Demos\Resources\DemoResource;
use Domain\Demos\Support\DemoDoor;
use Domain\Demos\Support\DemoRoute;
use Domain\Projects\Models\Project;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DemoDoor::class)]
final class DemoDoorTest extends EngineTestCase
{
    use OpensDemos;

    #[TestWith(['http://localhost:54720'])]
    #[TestWith(['http://nobody.localhost:54720'])]
    #[TestWith(['http://a.b.localhost:54720'])]
    public function test_an_address_that_is_no_demo_s_has_nothing(string $origin): void
    {
        $this->assertTrue($this->app->make(DemoDoor::class)->routeAt($origin)->launch->isEmpty());
    }

    public function test_without_a_grant_a_visit_is_sent_to_the_journal_and_nothing_is_reached(): void
    {
        $demo = $this->runningDemo();

        $standing = $this->app->make(DemoDoor::class)->routeAt($this->doorOf($demo));

        $this->assertStringEndsWith("/demos/{$demo->slug}/open", $standing->launch->getOrElse(''));
        $this->assertTrue($standing->socket->isEmpty());
    }

    public function test_a_grant_reaches_the_run_until_the_demo_stops(): void
    {
        [$demo, $grant] = $this->granted();

        $this->assertTrue($this->routeOf($demo, $grant)->socket->isDefined());

        $this->dispatch(new StopDemoCommand($demo->id));

        $this->assertTrue($this->routeOf($demo, $grant)->socket->isEmpty());
    }

    public function test_a_grant_ends_with_the_session_it_came_from(): void
    {
        [$demo, $grant, $session] = $this->granted();

        $this->endSession($session);

        $this->assertTrue($this->routeOf($demo, $grant)->socket->isEmpty());
    }

    public function test_who_may_no_longer_work_in_the_project_reaches_nothing(): void
    {
        [$demo, $grant] = $this->granted();

        Gate::policy(Project::class, DeniesProjectUse::class);
        $this->app->forgetScopedInstances();

        $this->assertTrue($this->routeOf($demo, $grant)->socket->isEmpty());
    }

    public function test_a_grant_of_another_demo_reaches_nothing(): void
    {
        [, $grant] = $this->granted();

        $standing = $this->app->make(DemoDoor::class)->routeAt('http://other-demo.localhost:54720', new Some($grant));

        $this->assertTrue($standing->socket->isEmpty());
    }

    /**
     * @return array{DemoResource, string, string}
     */
    private function granted(): array
    {
        $demo = $this->runningDemo();
        $session = $this->storedSession();
        $secret = $this->dispatch(new IssueDemoTicketCommand($demo->id, $session, self::JOURNAL));
        $grant = $this->dispatch(new TakeDemoTicketCommand($secret, self::JOURNAL, $this->doorOf($demo)));

        return [$demo, $grant->getOrElse(''), $session];
    }

    /**
     * @param  DemoResource  $demo
     * @param  string  $grant
     * @return DemoRoute
     */
    private function routeOf(DemoResource $demo, string $grant): DemoRoute
    {
        return $this->app->make(DemoDoor::class)->routeAt($this->doorOf($demo), new Some($grant));
    }
}
