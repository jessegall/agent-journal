<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Pages;

use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Resources\RepositoryImportResource;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Domain\Projects\Commands\RetryProjectImport\RetryProjectImportCommand;
use Domain\Projects\Http\Menus\ProjectImportMenuExtension;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProjectImportMenuExtension::class)]
final class ProjectImportMenuExtensionTest extends EngineTestCase
{
    use SeedsIntegrations;

    private const string GROUP = 'import';

    public function test_a_project_whose_clone_failed_offers_to_clone_again(): void
    {
        $failed = $this->failedImport();

        $this->assertContains(self::GROUP, $this->groupKeysOf($failed));
    }

    public function test_an_account_github_no_longer_grants_offers_no_clone_again_and_refuses_one(): void
    {
        $failed = $this->failedImport();

        $this->connectGithubInAnotherWay();

        $this->assertNotContains(self::GROUP, $this->groupKeysOf($failed));

        $this->assertThrows(
            fn () => $this->dispatch(new RetryProjectImportCommand($failed->projectId->get())),
            IntegrationAccountRefused::class,
        );
    }

    public function test_a_project_whose_retry_runs_or_cloned_offers_no_clone_again(): void
    {
        $failed = $this->failedImport();
        $fill = $this->dispatch(new RetryProjectImportCommand($failed->projectId->get()));

        $this->assertNotContains(self::GROUP, $this->groupKeysOf($failed));

        $this->completeImport(RepositoryImport::query()->forFill($fill->id)->firstOrFail()->asResource());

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
        $request = new MenuRequest(RecordMenu::KEY, $subject, $this->current()->actor());
        $menu = $this->app->make(ContextMenuRegistry::class)->open($request)->get();

        return array_column($menu->toArray()['groups'], 'key');
    }
}
