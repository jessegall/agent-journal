<?php

declare(strict_types=1);

namespace Domain\Integrations;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Enums\Icon;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Integrations\Commands\CreateIntegrationAccount\CreateIntegrationAccountCommand;
use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Commands\CreateRepositoryPublication\CreateRepositoryPublicationCommand;
use Domain\Integrations\Commands\DeleteIntegrationAccount\DeleteIntegrationAccountCommand;
use Domain\Integrations\Commands\RenewConnectCode\RenewConnectCodeCommand;
use Domain\Integrations\Commands\RenewIntegrationAccount\RenewIntegrationAccountCommand;
use Domain\Integrations\Commands\StartCloneAttempt\StartCloneAttemptCommand;
use Domain\Integrations\Commands\StartPushAttempt\StartPushAttemptCommand;
use Domain\Integrations\Commands\StartRepositoryReimport\StartRepositoryReimportCommand;
use Domain\Integrations\Commands\UpdateIntegrationAccount\UpdateIntegrationAccountCommand;
use Domain\Integrations\Commands\UpdateRepositoryImport\UpdateRepositoryImportCommand;
use Domain\Integrations\Commands\UpdateRepositoryPublication\UpdateRepositoryPublicationCommand;
use Domain\Integrations\Http\AccountRecipientReaderExtension;
use Domain\Integrations\Http\Menus\GithubRepositoriesMenu;
use Domain\Integrations\Http\Menus\PublishProjectMenuExtension;
use Domain\Integrations\Http\Menus\RecloneMenuExtension;
use Domain\Integrations\Http\Pages\IntegrationListPage;
use Domain\Integrations\Http\Pages\IntegrationShowPage;
use Domain\Integrations\Http\Pages\IntegrationsIndexPage;
use Domain\Integrations\Http\Pages\Setups\GithubCommandSetupPage;
use Domain\Integrations\Http\Pages\Setups\GithubConnectingSetupPage;
use Domain\Integrations\Http\Pages\Setups\GithubRepositoriesSetupPage;
use Domain\Integrations\Http\Pages\Setups\GithubRepositoryPreviewSetupPage;
use Domain\Integrations\Http\Pages\Setups\GithubSetupPage;
use Domain\Integrations\Http\Pages\Setups\GithubTokenSetupPage;
use Domain\Integrations\Http\RepositoryImportReaderExtension;
use Domain\Integrations\Http\Setups\GithubSetupOption;
use Domain\Integrations\Jobs\ResumeCloneWork;
use Domain\Integrations\Mcp\Tools\CreateIntegrationAccountTool;
use Domain\Integrations\Mcp\Tools\CreateRepositoryImportTool;
use Domain\Integrations\Mcp\Tools\DeleteIntegrationAccountTool;
use Domain\Integrations\Mcp\Tools\IndexIntegrationsTool;
use Domain\Integrations\Mcp\Tools\ReadIntegrationTool;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\RunningCloneWork;
use Domain\Integrations\Support\ServiceFileValidator;
use Domain\Projects\ProjectsDomain;
use Override;

/**
 * The Integrations domain: an actor's accounts with outside services, GitHub first, and the repositories cloned into
 * projects through them.
 */
#[Registers(
    models: ['integration' => IntegrationAccount::class],
    commands: [
        CreateIntegrationAccountCommand::class,
        UpdateIntegrationAccountCommand::class,
        RenewConnectCodeCommand::class,
        RenewIntegrationAccountCommand::class,
        DeleteIntegrationAccountCommand::class,
        CreateRepositoryImportCommand::class,
        UpdateRepositoryImportCommand::class,
        StartCloneAttemptCommand::class,
        StartRepositoryReimportCommand::class,
        CreateRepositoryPublicationCommand::class,
        UpdateRepositoryPublicationCommand::class,
        StartPushAttemptCommand::class,
    ],
    tools: [
        CreateIntegrationAccountTool::class,
        DeleteIntegrationAccountTool::class,
        CreateRepositoryImportTool::class,
        IndexIntegrationsTool::class,
        ReadIntegrationTool::class,
    ],
    pages: [
        IntegrationsIndexPage::class,
        IntegrationListPage::class,
        IntegrationShowPage::class,
        GithubSetupPage::class,
        GithubCommandSetupPage::class,
        GithubTokenSetupPage::class,
        GithubRepositoriesSetupPage::class,
        GithubRepositoryPreviewSetupPage::class,
        GithubConnectingSetupPage::class,
    ],
    extensions: [
        RunningCloneWork::class,
        GithubSetupOption::class,
        GithubRepositoriesMenu::class,
        ServiceFileValidator::class,
        RecloneMenuExtension::class,
        PublishProjectMenuExtension::class,
        RepositoryImportReaderExtension::class,
        AccountRecipientReaderExtension::class,
        ResumeCloneWork::class,
    ],
)]
final readonly class IntegrationsDomain implements Domain
{
    #[Override]
    public function title(): string
    {
        return __('integrations.domain.title');
    }

    #[Override]
    public function description(): string
    {
        return __('integrations.domain.description');
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [InboxesDomain::class, ProjectsDomain::class],
        );
    }

    #[Override]
    public function listeners(): array
    {
        return [];
    }

    #[Override]
    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    #[Override]
    public function routes(): array
    {
        return [dirname(__DIR__).'/routes/web.php'];
    }

    #[Override]
    public function settings(): array
    {
        return [];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem(
                'integrations.index',
                __('integrations.navigation.label'),
                Icon::Connections,
                section: NavigationSection::Projects,
                position: 30,
            ),
        );
    }
}
