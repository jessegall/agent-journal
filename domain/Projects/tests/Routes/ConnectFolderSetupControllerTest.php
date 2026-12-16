<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Http\Controllers\ConnectFolderSetupController;
use Domain\Projects\Models\Project;

#[Tests(ConnectFolderSetupController::class)]
final class ConnectFolderSetupControllerTest extends EngineTestCase
{
    /**
     * The home.
     */
    private const string HOME = '/Users/octo';

    public function test_the_chosen_folder_becomes_a_project_named_after_it(): void
    {
        $this->actor();

        $home = $this->shareHomeFolder();

        $this->post(route('setup.connect.folder.store'), [
            'folder' => $home.'/code/site',
            'next' => '/setup/connected',
        ])->assertRedirect(route('setup.connected'));

        $project = Project::query()->firstOrFail();

        $this->assertSame('site', $project->name);
        $this->assertSame($home.'/code/site', $project->folderLocation()->get());
    }

    public function test_a_folder_the_bridge_does_not_show_is_refused_with_its_reason(): void
    {
        $this->withExceptionHandling();
        $this->actor();
        $this->shareHomeFolder();

        $this->from(route('setup.connect.folder'))->post(route('setup.connect.folder.store'), [
            'folder' => '/Volumes/Backup/site',
            'next' => '/setup/connected',
        ])
            ->assertRedirect(route('setup.connect.folder'))
            ->assertSessionHasErrors('folder');

        $this->assertSame(0, Project::query()->count());
    }

    /**
     * Shares a test folder holding code/site as the machine's home folder, and gives its path on the machine.
     */
    private function shareHomeFolder(): string
    {
        $mount = storage_path('framework/testing/bridge-'.uniqid());

        mkdir($mount.'/code/site', 0777, true);
        mkdir($mount.'/.hidden');

        config([
            'journal.system_bridge.enabled' => true,
            'journal.system_bridge.host_folder' => self::HOME,
            'journal.system_bridge.mount' => $mount,
        ]);

        return self::HOME;
    }
}
