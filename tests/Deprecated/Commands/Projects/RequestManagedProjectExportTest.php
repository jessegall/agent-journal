<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Projects;

use App\Deprecated\Projects\Commands\RequestManagedProjectExport\RequestManagedProjectExportCommand;
use Illuminate\Support\Facades\File;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

#[TestsCommand(RequestManagedProjectExportCommand::class)]
final class RequestManagedProjectExportTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_each_request_gets_a_free_id_listed_once_for_the_updater_to_make(): void
    {
        $managed = (string) config('project-exports.managed');
        $this->journal->owner()->exportFolders(['clone-orchard' => '/srv/orchard']);

        $first = $this->journal->asSystem(new RequestManagedProjectExportCommand('clone-shop'))->get()->key;
        $second = $this->journal->asSystem(new RequestManagedProjectExportCommand('clone-shop'))->get()->key;
        $taken = $this->journal->asSystem(new RequestManagedProjectExportCommand('clone-orchard'))->get()->key;

        $this->assertSame(['clone-shop', 'clone-shop-2', 'clone-orchard-2'], [$first, $second, $taken]);
        $listed = File::lines(base_path($managed))->filter()->values()->all();
        $this->assertSame(['clone-shop', 'clone-shop-2', 'clone-orchard-2'], $listed);
    }
}
