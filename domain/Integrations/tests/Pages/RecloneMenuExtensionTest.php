<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Integrations\Commands\StartRepositoryReimport\StartRepositoryReimportCommand;
use Domain\Integrations\Commands\UpdateRepositoryImport\UpdateRepositoryImportCommand;
use Domain\Integrations\Data\UpdateRepositoryImportData;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Http\Menus\RecloneMenuExtension;
use Domain\Integrations\Resources\RepositoryImportResource;
use Domain\Integrations\Tests\Support\SeedsIntegrations;

#[Tests(RecloneMenuExtension::class)]
final class RecloneMenuExtensionTest extends EngineTestCase
{
    use SeedsIntegrations;

    /**
     * The group.
     */
    private const string GROUP = 'reclone';

    public function test_a_project_whose_clone_failed_offers_to_clone_again(): void
    {
        $failed = $this->failedImport();

        $this->assertContains(self::GROUP, $this->groupKeysOf($failed));
    }

    public function test_a_withdrawn_service_offers_no_clone_again_and_refuses_one(): void
    {
        $failed = $this->failedImport();

        $this->withdrawServices();

        $this->assertNotContains(self::GROUP, $this->groupKeysOf($failed));
        $this->assertThrows(fn () => $this->dispatch(new StartRepositoryReimportCommand($failed->id)), IntegrationAccountRefused::class);
    }

    public function test_a_project_whose_retry_runs_or_cloned_offers_no_clone_again(): void
    {
        $failed = $this->failedImport();
        $again = $this->dispatch(new StartRepositoryReimportCommand($failed->id));

        $this->assertNotContains(self::GROUP, $this->groupKeysOf($failed));

        $this->dispatch(new UpdateRepositoryImportCommand($again->id, UpdateRepositoryImportData::cloned()));

        $this->assertNotContains(self::GROUP, $this->groupKeysOf($failed));
    }

    /**
     * The keys of the groups of the menu of the import's project.
     *
     * @param  RepositoryImportResource  $import
     * @return list<string>
     */
    private function groupKeysOf(RepositoryImportResource $import): array
    {
        $subject = "project:{$import->projectId->get()}";
        $request = MenuRequest::from(['key' => RecordMenu::KEY, 'subject' => $subject, 'actor' => $this->actor()]);
        $menu = $this->app->make(ContextMenuRegistry::class)->open($request)->get();

        return array_column($menu->toArray()['groups'], 'key');
    }
}
