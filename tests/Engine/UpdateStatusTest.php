<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use App\Engine\Updates\Dto\UpdateStatus;
use App\Engine\Updates\Enums\UpdateBarStatus;
use App\Engine\Updates\Enums\VersionStatus;
use App\Engine\Updates\UpdateFolder;
use Carbon\CarbonImmutable;

#[EngineTest(UpdateStatus::class)]
final class UpdateStatusTest extends EngineTestCase
{
    /**
     * The installed.
     */
    private const string INSTALLED = '1111111aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    public function test_an_update_whose_updater_wrote_lately_that_it_runs_is_updating(): void
    {
        $now = CarbonImmutable::now();

        $this->writeStatus("running=yes\nbeat=".($now->getTimestamp() - 5));

        $status = $this->app->make(UpdateFolder::class)->status();

        $this->assertTrue($status->isUpdating($now));
        $this->assertTrue($status->state($now)->is(VersionStatus::Updating));
        $this->assertTrue($status->barStatus($now)->select(UpdateBarStatus::Working)->isDefined());
    }

    public function test_an_update_whose_updater_stopped_writing_is_no_longer_updating(): void
    {
        $now = CarbonImmutable::now();

        $this->writeStatus("running=yes\nbeat=".($now->getTimestamp() - 31));

        $status = $this->app->make(UpdateFolder::class)->status();

        $this->assertFalse($status->isUpdating($now));
        $this->assertTrue($status->state($now)->is(VersionStatus::UpToDate));
        $this->assertTrue($status->barStatus($now)->isEmpty());
    }

    public function test_an_update_of_an_updater_that_writes_no_heartbeat_is_updating(): void
    {
        $now = CarbonImmutable::now();

        $this->writeStatus('running=yes');

        $status = $this->app->make(UpdateFolder::class)->status();

        $this->assertTrue($status->isUpdating($now));
        $this->assertTrue($status->barStatus($now)->select(UpdateBarStatus::Working)->isDefined());
    }

    public function test_a_fresh_heartbeat_of_an_updater_that_runs_nothing_is_not_updating(): void
    {
        $now = CarbonImmutable::now();

        $this->writeStatus("running=no\nbeat=".$now->getTimestamp());

        $status = $this->app->make(UpdateFolder::class)->status();

        $this->assertFalse($status->isUpdating($now));
    }

    /**
     * Writes the status file the host updater writes, with the installed commit and the given lines, in a folder of the
     * test's own.
     */
    public function test_a_requested_update_is_updating_until_the_updater_takes_it(): void
    {
        $now = CarbonImmutable::now();

        $this->writeStatus('running=no');

        $folder = $this->app->make(UpdateFolder::class);

        $folder->requestUpdate($now);

        $this->assertTrue($folder->status()->isUpdating($now));
        $this->assertTrue($folder->status()->barStatus($now)->select(UpdateBarStatus::Working)->isDefined());

        $this->assertFalse($folder->status()->isUpdating($now->addMinutes(3)));
    }

    public function test_a_requested_update_shows_none_of_the_run_before_it(): void
    {
        $now = CarbonImmutable::now();

        $this->writeStatus("running=no\ntarget=2222222222222222222222222222222222222222\nstep=restart\nstarted=".$now->subMinutes(22)->getTimestamp());

        $folder = $this->app->make(UpdateFolder::class);

        $folder->requestUpdate($now);

        $status = $folder->status();

        $this->assertTrue($status->step->isEmpty());
        $this->assertSame($status->requested->get()->getTimestamp(), $status->started->get()->getTimestamp());
        $this->assertTrue($status->target->isEmpty());
    }

    private function writeStatus(string $lines): void
    {
        $folder = sys_get_temp_dir().'/journal-updates-'.bin2hex(random_bytes(4));

        config(['journal.updates.folder' => $folder]);

        mkdir($folder);

        file_put_contents("{$folder}/status", 'installed='.self::INSTALLED."\n{$lines}\n");
    }
}
