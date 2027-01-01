<?php

declare(strict_types=1);

namespace Domain\Demos\Tests\Commands;

use Domain\Demos\Commands\CreateDemo\CreateDemoCommand;
use Domain\Demos\Commands\ReadyDemoRun\ReadyDemoRunCommand;
use Domain\Demos\Commands\StopDemo\StopDemoCommand;
use Domain\Demos\Data\DemoRunData;
use Domain\Demos\Enums\DemoState;
use Domain\Demos\Enums\DemoStopReason;
use Domain\Demos\Exceptions\DemoRefused;
use Domain\Demos\Models\Demo;
use Domain\Demos\Tests\Support\SeedsDemos;
use Illuminate\Support\Facades\Gate;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateDemoCommand::class)]
final class CreateDemoTest extends EngineTestCase
{
    use SeedsDemos;

    public function test_one_demo_per_project_and_commit_however_often_it_is_asked(): void
    {
        $first = $this->demo();
        $again = $this->dispatch(new CreateDemoCommand($first->projectId, $this->demoData()));

        $this->assertSame($first->id, $again->id);
        $this->assertSame(1, Demo::query()->count());
        $this->assertSame([DemoState::Starting, 1], [$this->kept($first)->state, $this->kept($first)->run_number]);
    }

    public function test_other_settings_for_the_same_commit_are_refused(): void
    {
        $demo = $this->demo();

        $this->expectException(DemoRefused::class);

        $this->dispatch(new CreateDemoCommand($demo->projectId, $this->demoData(port: 9000)));
    }

    public function test_a_demo_over_the_total_is_refused_and_no_demo_is_deleted(): void
    {
        $first = $this->demo();

        $this->dispatch(new StopDemoCommand($first->id));

        try {
            $this->dispatch(new CreateDemoCommand(
                $first->projectId,
                $this->demoData(commit: str_repeat('a', 40)),
                8 * 1024 ** 3,
            ));
            $this->fail('The demo was made over the total.');
        } catch (DemoRefused $refusal) {
            $this->assertStringContainsString('"Weekend shop"', $refusal->getMessage());
            $this->assertStringContainsString("/demos/{$first->slug}", $refusal->getMessage());
        }

        $this->assertSame(1, Demo::query()->count());
        $this->assertSame(DemoState::Stopped, $this->kept($first)->state);
    }

    public function test_the_refusal_names_no_demo_the_actor_may_not_see(): void
    {
        $first = $this->demo();

        Gate::before(static fn ($user, string $ability, array $arguments): bool|null => $ability === 'view' ? false : null);

        try {
            $this->dispatch(new CreateDemoCommand(
                $first->projectId,
                $this->demoData(commit: str_repeat('a', 40)),
                8 * 1024 ** 3,
            ));
            $this->fail('The demo was made over the total.');
        } catch (DemoRefused $refusal) {
            $this->assertStringNotContainsString($first->slug, $refusal->getMessage());
        }
    }

    public function test_a_third_demo_takes_the_place_of_the_one_longest_idle(): void
    {
        $first = $this->demo();

        $this->dispatch(new ReadyDemoRunCommand($first->id, DemoRunData::new(1)));
        $this->travel(1)->minutes();

        $second = $this->dispatch(new CreateDemoCommand($first->projectId, $this->demoData(commit: str_repeat('a', 40))));

        $this->dispatch(new ReadyDemoRunCommand($second->id, DemoRunData::new(1)));

        $third = $this->dispatch(new CreateDemoCommand($first->projectId, $this->demoData(commit: str_repeat('b', 40))));

        $this->assertSame(DemoStopReason::LowMemory, $this->kept($first)->stop_reason);
        $this->assertSame(DemoState::Idle, $this->kept($second)->state);
        $this->assertSame(DemoState::Starting, $this->kept($third)->state);
    }

    public function test_a_repeated_call_leaves_a_demo_stopped_by_hand_stopped(): void
    {
        $demo = $this->demo();

        $this->dispatch(new StopDemoCommand($demo->id));
        $this->dispatch(new CreateDemoCommand($demo->projectId, $this->demoData()));

        $this->assertSame(DemoState::Stopped, $this->kept($demo)->state);
        $this->assertSame(DemoStopReason::ByHand, $this->kept($demo)->stop_reason);
    }
}
