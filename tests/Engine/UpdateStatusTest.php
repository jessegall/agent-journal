<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Options\None;
use App\Engine\Updates\Dto\UpdateStatus;
use App\Engine\Updates\Enums\UpdateBarStatus;
use App\Engine\Updates\Enums\VersionStatus;
use App\Engine\Updates\UpdateFolder;
use Carbon\CarbonImmutable;
use Illuminate\Filesystem\Filesystem;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateStatus::class)]
final class UpdateStatusTest extends EngineTestCase
{
    private const string INSTALLED = '1111111aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    public function test_the_last_successful_update_survives_later_runs(): void
    {
        foreach (['updated', 'failed', 'running'] as $result) {
            $status = UpdateStatus::ofStatusFile("result={$result}\nupdated=100\nfinished=200", new None());

            $this->assertSame(100, $status->updated->get()->getTimestamp());
        }
    }

    public function test_an_old_successful_status_uses_its_finish_time(): void
    {
        $success = UpdateStatus::ofStatusFile("result=updated\nfinished=100", new None());
        $failure = UpdateStatus::ofStatusFile("result=failed\nfinished=200", new None());
        $extension = UpdateStatus::ofStatusFile("result=updated\nfinished=200\nchange=install", new None());

        $this->assertSame(100, $success->updated->get()->getTimestamp());
        $this->assertTrue($failure->updated->isEmpty());
        $this->assertTrue($extension->updated->isEmpty());
    }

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
        // The bar stays a while longer, to say that no news came.
        $this->assertTrue($status->barStatus($now)->select(UpdateBarStatus::Working)->isDefined());
        $this->assertTrue($status->barStatus($now->addMinutes(10))->isEmpty());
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

    public function test_a_file_the_updater_replaces_just_while_it_is_read_counts_as_not_there(): void
    {
        $this->writeStatus('running=yes');

        unlink(config('journal.updates.folder').'/reports/status');

        // Finds every file, as the look just before the updater took it away did.
        $this->app->instance(Filesystem::class, new class extends Filesystem
        {
            #[Override]
            public function exists($path): bool
            {
                return true;
            }
        });

        $folder = $this->app->make(UpdateFolder::class);

        $this->assertTrue($folder->status()->step->isEmpty());
        $this->assertTrue($folder->status()->requested->isEmpty());
        $this->assertTrue($folder->lastLog()->isEmpty());
    }

    private function writeStatus(string $lines): void
    {
        $folder = sys_get_temp_dir().'/journal-updates-'.bin2hex(random_bytes(4));

        config(['journal.updates.folder' => $folder]);

        mkdir("{$folder}/reports", 0777, true);

        file_put_contents("{$folder}/reports/status", 'installed='.self::INSTALLED."\n{$lines}\n");
    }
}
