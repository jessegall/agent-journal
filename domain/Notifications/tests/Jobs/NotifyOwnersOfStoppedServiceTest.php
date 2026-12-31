<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Jobs;

use Domain\Notifications\Jobs\NotifyOwnersOfStoppedService;
use Domain\Notifications\Models\Notification;
use Domain\Notifications\Tests\Support\InterruptsNotifications;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesUpdaterReports;

#[TestSubject(NotifyOwnersOfStoppedService::class)]
final class NotifyOwnersOfStoppedServiceTest extends EngineTestCase
{
    use InterruptsNotifications;
    use WritesUpdaterReports;

    #[TestWith([1], 'before the first owner')]
    #[TestWith([2], 'between the two owners')]
    public function test_an_interrupted_notice_reaches_each_owner_once_also_when_it_is_given_up_later(int $interruptedAt): void
    {
        $owners = [$this->actingOwner()->actorId(), $this->makeOwner($this->newActor())->actorId()];

        foreach (['back' => [1, 1], 'gave-up' => [2, 2]] as $outcome => $expected) {
            $this->report($outcome);
            $this->dispatchInterrupted($interruptedAt, new NotifyOwnersOfStoppedService());
            $this->look();
            $this->look();

            $this->assertSame($expected, $this->notificationsOfEach($owners));
        }
    }

    #[TestWith(['back'], 'it came back')]
    #[TestWith(['gave-up'], 'it did not come back')]
    public function test_the_owners_are_notified_once_of_a_service_that_stopped(string $outcome): void
    {
        $this->actingOwner();

        $this->report($outcome);
        $this->look();
        $this->look();

        $this->assertSame(1, Notification::query()->count());
    }

    public function test_nothing_is_said_while_the_service_may_still_come_back(): void
    {
        $this->actingOwner();

        $this->report('down');
        $this->look();

        $this->assertSame(0, Notification::query()->count());
    }

    public function test_a_stop_given_up_on_is_told_after_it_was_back_for_a_moment_and_nothing_after_that(): void
    {
        $this->actingOwner();

        foreach (['back', 'gave-up', 'back'] as $outcome) {
            $this->report($outcome);
            $this->look();
        }

        $this->assertSame(2, Notification::query()->count());
    }

    private function report(string $outcome): void
    {
        $this->writeServices(['app' => ['1.00%', '64MiB']]);
        $this->writeReport('stopped-services', "agent-docker\t{$outcome}\tmemory\t137\t1800000000\n");
    }

    /**
     * Runs the job as the clock does, while nobody acts.
     */
    private function look(): void
    {
        dispatch_sync(new NotifyOwnersOfStoppedService());
    }
}
