<?php

declare(strict_types=1);

namespace Tests\Commands\Projects;

use App\Projects\Commands\AskManagedProjectExport\AskManagedProjectExportCommand;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

#[TestsCommand(AskManagedProjectExportCommand::class)]
final class AskManagedProjectExportTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_each_ask_gets_a_free_id_listed_once_for_the_updater_to_make(): void
    {
        $managed = 'storage/framework/testing/managed-'.Str::lower(Str::random(8)).'.list';
        $this->app['config']->set('project-exports.managed', $managed);
        $this->journal->owner()->exportFolders(['clone-orchard' => '/srv/orchard']);

        $first = $this->journal->asSystem(new AskManagedProjectExportCommand('clone-shop'));
        $second = $this->journal->asSystem(new AskManagedProjectExportCommand('clone-shop'));
        $taken = $this->journal->asSystem(new AskManagedProjectExportCommand('clone-orchard'));

        $this->assertSame(['clone-shop', 'clone-shop-2', 'clone-orchard-2'], [$first, $second, $taken]);
        $this->assertSame("clone-shop\nclone-shop-2\nclone-orchard-2\n", File::get(base_path($managed)));
    }
}
