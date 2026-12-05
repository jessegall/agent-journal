<?php

declare(strict_types=1);

namespace Tests\Machinery\Seeding;

use App\Setups\Enums\SetupStatus;
use App\Setups\Models\SetupRun;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\Seeding\TestJournal;
use Tests\TestCase;

#[TestsMachinery(TestJournal::class)]
final class TestJournalSetupsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_welcome_run_is_walked_to_the_named_step(): void
    {
        $run = $this->journal->welcomeRunAt('ready');

        $this->assertSame(['ready', 6], [$run->step_key, $run->revision]);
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

    public function test_a_finished_folder_search_offers_its_paths(): void
    {
        $search = $this->journal->foundFolders('shop', ['/srv/shop']);

        $this->assertSame(['shop', 'finished', ['/srv/shop']], [$search->name, $search->status, $search->paths]);
    }
}
