<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Jobs;

use App\Engine\Extensions\Fit\FitFile;
use App\Engine\Options\Some;
use Domain\Notifications\Jobs\NotifyOwnersOfLeftOutExtension;
use Domain\Notifications\Models\Notification;
use Domain\Notifications\Tests\Support\InterruptsNotifications;
use PHPUnit\Framework\Attributes\TestWith;
use Illuminate\Support\Facades\File;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NotifyOwnersOfLeftOutExtension::class)]
final class NotifyOwnersOfLeftOutExtensionTest extends EngineTestCase
{
    use InterruptsNotifications;

    #[TestWith([1], 'before the first owner')]
    #[TestWith([2], 'between the two owners')]
    public function test_an_interrupted_notice_reaches_each_owner_once(int $interruptedAt): void
    {
        $owners = [$this->actingOwner()->actorId(), $this->makeOwner($this->newActor())->actorId()];
        $this->beforeApplicationDestroyed(static fn (): bool => File::delete(base_path(FitFile::FILE)));

        $this->tried('one', new Some('NavigationCountSource::countsFor'));
        $this->dispatchInterrupted($interruptedAt, new NotifyOwnersOfLeftOutExtension());
        $this->look();
        $this->look();

        $this->assertSame([1, 1], $this->notificationsOfEach($owners));
    }

    public function test_the_owners_are_notified_once_for_each_version_that_does_not_fit(): void
    {
        $this->actingOwner();
        $this->beforeApplicationDestroyed(static fn (): bool => File::delete(base_path(FitFile::FILE)));

        $this->tried('one', new Some('NavigationCountSource::countsFor'));
        $this->look();
        $this->look();

        $this->assertSame(1, Notification::query()->count());

        $this->tried('two', new Some('NavigationCountSource::countsFor'));
        $this->look();

        $this->assertSame(2, Notification::query()->count());
    }

    /**
     * @param  string  $version
     * @param  Some  $fault
     * @return void
     */
    private function tried(string $version, Some $fault): void
    {
        $this->app->make(FitFile::class)->keep('acme/box-labels', $version, isFromComposer: true, fault: $fault);
    }

    /**
     * Runs the job as the clock does, while nobody acts.
     */
    private function look(): void
    {
        dispatch_sync(new NotifyOwnersOfLeftOutExtension());
    }
}
