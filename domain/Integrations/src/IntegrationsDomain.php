<?php

declare(strict_types=1);

namespace Domain\Integrations;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Enums\Icon;
use App\Http\Pages\Setups\Contracts\SetupOptionProvider;
use Domain\Core\Actors\ActorsDomain;
use Domain\Integrations\Commands\CreateClonedProject\CreateClonedProjectCommand;
use Domain\Integrations\Commands\CreateIntegrationAccount\CreateIntegrationAccountCommand;
use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Commands\DeleteIntegrationAccount\DeleteIntegrationAccountCommand;
use Domain\Integrations\Commands\UpdateIntegrationAccount\UpdateIntegrationAccountCommand;
use Domain\Integrations\Commands\UpdateRepositoryImport\UpdateRepositoryImportCommand;
use Domain\Integrations\Events\IntegrationAccountDeleted;
use Domain\Integrations\Events\RepositoryImportUpdated;
use Domain\Integrations\Http\Setups\GithubSetupOption;
use Domain\Integrations\Listeners\CreateClonedProject;
use Domain\Integrations\Listeners\EraseDeletedAccountToken;
use Domain\Integrations\Mcp\Tools\CreateIntegrationAccountTool;
use Domain\Integrations\Mcp\Tools\CreateRepositoryImportTool;
use Domain\Integrations\Mcp\Tools\DeleteIntegrationAccountTool;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Projects\ProjectsDomain;

/**
 * The Integrations domain: an actor's accounts with outside services, GitHub first, and the repositories cloned into
 * projects through them.
 */
final readonly class IntegrationsDomain implements Domain, SetupOptionProvider
{
    // ----------[ Registration ]----------

    public function requires(): array
    {
        return [
            ActorsDomain::class,
            ProjectsDomain::class,
        ];
    }

    public function api(): string
    {
        return IntegrationsApi::class;
    }

    public function commands(): array
    {
        return [
            CreateIntegrationAccountCommand::class,
            UpdateIntegrationAccountCommand::class,
            DeleteIntegrationAccountCommand::class,
            CreateRepositoryImportCommand::class,
            UpdateRepositoryImportCommand::class,
            CreateClonedProjectCommand::class,
        ];
    }

    public function mcpTools(): array
    {
        return [
            CreateIntegrationAccountTool::class,
            DeleteIntegrationAccountTool::class,
            CreateRepositoryImportTool::class,
        ];
    }

    public function listeners(): array
    {
        return [
            IntegrationAccountDeleted::class => [
                EraseDeletedAccountToken::class,
            ],
            RepositoryImportUpdated::class => [
                CreateClonedProject::class,
            ],
        ];
    }

    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    public function routes(): array
    {
        return [
            dirname(__DIR__).'/routes/web.php',
        ];
    }

    public function recordTypes(): array
    {
        return [
            'integration' => IntegrationAccount::class,
        ];
    }

    public function searchProvider(): SearchProvider
    {
        return new IntegrationSearch();
    }

    public function settings(): array
    {
        return [];
    }

    public function states(): array
    {
        return [];
    }

    /**
     * The domain's pages in the side navigation.
     */
    public function navigation(): Navigation
    {
        return Navigation::of(new NavigationItem('integrations.index', 'Integrations', Icon::Connections));
    }

    public function childPages(): array
    {
        return [];
    }

    public function setupOptions(): array
    {
        return [
            GithubSetupOption::class,
        ];
    }
}
