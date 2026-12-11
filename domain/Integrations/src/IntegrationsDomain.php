<?php

declare(strict_types=1);

namespace Domain\Integrations;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Http\Enums\Icon;
use Domain\Core\Actors\ActorsDomain;
use Domain\Integrations\Commands\CreateClonedProject\CreateClonedProjectHandler;
use Domain\Integrations\Commands\CreateIntegrationAccount\CreateIntegrationAccountHandler;
use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportHandler;
use Domain\Integrations\Commands\DeleteIntegrationAccount\DeleteIntegrationAccountHandler;
use Domain\Integrations\Commands\UpdateIntegrationAccount\UpdateIntegrationAccountHandler;
use Domain\Integrations\Commands\UpdateRepositoryImport\UpdateRepositoryImportHandler;
use Domain\Integrations\Events\IntegrationAccountDeleted;
use Domain\Integrations\Events\RepositoryImportUpdated;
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
final readonly class IntegrationsDomain implements Domain
{
    // ----------[ Registration ]----------

    public function requires(): array
    {
        return [
            ActorsDomain::class,
            ProjectsDomain::class,
        ];
    }

    public function handlers(): array
    {
        return [
            CreateIntegrationAccountHandler::class,
            UpdateIntegrationAccountHandler::class,
            DeleteIntegrationAccountHandler::class,
            CreateRepositoryImportHandler::class,
            UpdateRepositoryImportHandler::class,
            CreateClonedProjectHandler::class,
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
            IntegrationAccountDeleted::class => [EraseDeletedAccountToken::class],
            RepositoryImportUpdated::class => [CreateClonedProject::class],
        ];
    }

    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    public function routes(): array
    {
        return [dirname(__DIR__).'/routes/web.php'];
    }

    public function recordTypes(): array
    {
        return ['integration' => IntegrationAccount::class];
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
        return Navigation::of(
            new NavigationItem(
                'integrations.index',
                'Integrations',
                Icon::Connections,
            ),
        );
    }
}
