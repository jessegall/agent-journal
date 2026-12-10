<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Seeding;

use App\Deprecated\Setups\Enums\SetupStatus;
use App\Deprecated\Setups\Models\SetupRun;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\TestCase;

#[TestsMachinery(TestJournal::class)]
final class TestJournalSetupsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_welcome_run_is_walked_to_the_named_step(): void
    {
        $run = $this->journal->welcomeRunAt('ready');

        $this->assertSame(['ready', 7], [$run->step_key, $run->revision]);
    }

    public function test_the_welcome_run_reaches_its_repository_step_from_the_folder_step(): void
    {
        $run = $this->journal->welcomeRunAtRepository();

        $this->assertSame(['repository', 3], [$run->step_key, $run->revision]);
    }

    public function test_the_owners_setups_are_set_aside(): void
    {
        $this->journal->owner()->setupsSetAside();

        $statuses = SetupRun::query()->acrossActors()->pluck('status')->unique()->values()->all();
        $this->assertSame([SetupStatus::Dismissed], $statuses);
    }
}
