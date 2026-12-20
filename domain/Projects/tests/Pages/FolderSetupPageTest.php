<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Pages;

use Domain\Projects\Enums\FolderLinkWay;
use Domain\Projects\Http\Pages\Setups\FolderSetupPage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(FolderSetupPage::class)]
final class FolderSetupPageTest extends EngineTestCase
{
    /**
     * The home.
     */
    private const string HOME = '/Users/octo';

    public function test_with_the_bridge_off_only_the_command_way_is_offered(): void
    {
        $this->actor();

        config(['journal.system_bridge.enabled' => false]);

        $this->get(route('setup.connect.folder'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('setups/Folder')
            ->where('header.stage', 2)
            ->where('folder.isBridgeOn', false)
            ->has('layout.options', 1)
            ->where('layout.options.0.choice', FolderLinkWay::Command->value)
            ->missing('folderListing'));
    }

    public function test_the_picker_reads_the_folders_of_a_folder_on_a_partial_reload(): void
    {
        $this->actor();

        $home = $this->shareHomeFolder();

        $this->get(route('setup.connect.folder'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('folder.isBridgeOn', true)
            ->where('layout.options.0.choice', FolderLinkWay::Picker->value)
            ->missing('folderListing')
            ->reloadOnly('folderListing', fn (AssertableInertia $reload) => $reload
                ->where('folderListing.path', $home)
                ->where('folderListing.folders', [$home.'/code'])
                ->where('folderListing.failure', null)));
    }

    public function test_a_folder_outside_the_shared_folder_is_refused_with_its_reason(): void
    {
        $this->actor();

        $this->shareHomeFolder();

        $this->get(
            route('setup.connect.folder', ['path' => '/Volumes/Backup']),
        )->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly('folderListing', fn (AssertableInertia $reload) => $reload
                ->where('folderListing.folders', [])
                ->where('folderListing.failure', str_contains(?, '/Volumes/Backup'))));
    }

    public function test_the_picker_finds_folders_by_the_words_typed(): void
    {
        $this->actor();

        $home = $this->shareHomeFolder();

        $this->get(
            route('setup.connect.folder', ['words' => 'SIT']),
        )->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly('folderMatches', fn (AssertableInertia $reload) => $reload
                ->where('folderMatches.folders', [$home.'/code/site'])
                ->where('folderMatches.failure', null)));
    }

    public function test_the_private_folders_of_the_machine_are_never_searched(): void
    {
        $this->actor();

        $this->shareHomeFolder();

        $this->get(
            route('setup.connect.folder', ['words' => 'Library']),
        )->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly('folderMatches', fn (AssertableInertia $reload) => $reload
                ->where('folderMatches.folders', [])
                ->where('folderMatches.failure', null)));
    }

    /**
     * Shares a test folder holding code/site as the machine's home folder, and gives its path on the machine.
     */
    private function shareHomeFolder(): string
    {
        $mount = storage_path('framework/testing/bridge-'.uniqid());

        mkdir($mount.'/code/site', 0777, true);
        mkdir($mount.'/.hidden');
        mkdir($mount.'/Library/site', 0777, true);

        config([
            'journal.system_bridge.enabled' => true,
            'journal.system_bridge.host_folder' => self::HOME,
            'journal.system_bridge.mount' => $mount,
        ]);

        return self::HOME;
    }
}
