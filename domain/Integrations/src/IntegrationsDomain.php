<?php

declare(strict_types=1);

namespace Domain\Integrations;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Contracts\ReleaseValidatorProvider;
use App\Engine\Domains\Contracts\RunningWorkSourceProvider;
use App\Engine\Domains\Contracts\ScheduledJobProvider;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Engine\Domains\ScheduledJob;
use App\Engine\Search\Contracts\SearchProvider;
use App\Enums\Icon;
use App\Http\Actions\ActionDefinition;
use App\Http\Actions\Contracts\ActionMarkProvider;
use App\Http\Actions\Dto\MarkPreview;
use App\Http\Menus\Contracts\MenuExtensionProvider;
use App\Http\Pages\Contracts\ReaderExtensionProvider;
use App\Http\Pages\Enums\MarkStep;
use App\Http\Pages\Setups\Contracts\SetupOptionProvider;
use App\Http\Screens\Contracts\ScreenProvider;
use Domain\Core\Actors\ActorsDomain;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Integrations\Commands\CreateIntegrationAccount\CreateIntegrationAccountCommand;
use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Commands\CreateRepositoryPublication\CreateRepositoryPublicationCommand;
use Domain\Integrations\Commands\DeleteIntegrationAccount\DeleteIntegrationAccountCommand;
use Domain\Integrations\Commands\RenewIntegrationAccount\RenewIntegrationAccountCommand;
use Domain\Integrations\Commands\StartCloneAttempt\StartCloneAttemptCommand;
use Domain\Integrations\Commands\StartPushAttempt\StartPushAttemptCommand;
use Domain\Integrations\Commands\StartRepositoryReimport\StartRepositoryReimportCommand;
use Domain\Integrations\Commands\UpdateIntegrationAccount\UpdateIntegrationAccountCommand;
use Domain\Integrations\Commands\UpdateRepositoryImport\UpdateRepositoryImportCommand;
use Domain\Integrations\Commands\UpdateRepositoryPublication\UpdateRepositoryPublicationCommand;
use Domain\Integrations\Http\AccountRecipientReaderExtension;
use Domain\Integrations\Http\Menus\PublishProjectMenuExtension;
use Domain\Integrations\Http\Menus\RecloneMenuExtension;
use Domain\Integrations\Http\Pages\AddProject\AddGithubAccountsPage;
use Domain\Integrations\Http\Pages\AddProject\AddGithubCommandPage;
use Domain\Integrations\Http\Pages\AddProject\AddGithubConnectingPage;
use Domain\Integrations\Http\Pages\AddProject\AddGithubProjectPage;
use Domain\Integrations\Http\Pages\AddProject\AddGithubRepositoriesPage;
use Domain\Integrations\Http\Pages\AddProject\AddGithubRepositoryPreviewPage;
use Domain\Integrations\Http\Pages\AddProject\AddGithubTokenPage;
use Domain\Integrations\Http\Pages\IntegrationApprovePage;
use Domain\Integrations\Http\Pages\IntegrationListPage;
use Domain\Integrations\Http\Pages\IntegrationShowPage;
use Domain\Integrations\Http\Pages\IntegrationsIndexPage;
use Domain\Integrations\Http\Pages\IntegrationTokenPage;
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
final readonly class IntegrationsDomain implements ActionMarkProvider, Domain, MenuExtensionProvider, ReaderExtensionProvider, ReleaseValidatorProvider, RunningWorkSourceProvider, ScheduledJobProvider, ScreenProvider, SetupOptionProvider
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
            required: [
                ActorsDomain::class,
                InboxesDomain::class,
                ProjectsDomain::class,
            ],
        );
    }

    #[Override]
    public function api(): string
    {
        return IntegrationsApi::class;
    }

    #[Override]
    public function commands(): array
    {
        return [
            CreateIntegrationAccountCommand::class,
            UpdateIntegrationAccountCommand::class,
            RenewIntegrationAccountCommand::class,
            DeleteIntegrationAccountCommand::class,
            CreateRepositoryImportCommand::class,
            UpdateRepositoryImportCommand::class,
            StartCloneAttemptCommand::class,
            StartRepositoryReimportCommand::class,
            CreateRepositoryPublicationCommand::class,
            UpdateRepositoryPublicationCommand::class,
            StartPushAttemptCommand::class,
        ];
    }

    #[Override]
    public function actionMarks(): array
    {
        $line = new MarkPreview(__('integrations.mark.request'), Icon::Connections);

        return [
            new ActionDefinition('integrations', MarkStep::Request, $line, isDefault: true),
        ];
    }

    #[Override]
    public function tools(): array
    {
        return [
            CreateIntegrationAccountTool::class,
            DeleteIntegrationAccountTool::class,
            CreateRepositoryImportTool::class,
            IndexIntegrationsTool::class,
            ReadIntegrationTool::class,
        ];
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
        return [
            dirname(__DIR__).'/routes/web.php',
        ];
    }

    #[Override]
    public function screens(): array
    {
        return [
            IntegrationsIndexPage::class,
            IntegrationApprovePage::class,
            IntegrationListPage::class,
            IntegrationTokenPage::class,
            IntegrationShowPage::class,
            GithubSetupPage::class,
            GithubCommandSetupPage::class,
            GithubTokenSetupPage::class,
            GithubRepositoriesSetupPage::class,
            GithubRepositoryPreviewSetupPage::class,
            GithubConnectingSetupPage::class,
            AddGithubProjectPage::class,
            AddGithubTokenPage::class,
            AddGithubCommandPage::class,
            AddGithubAccountsPage::class,
            AddGithubRepositoriesPage::class,
            AddGithubRepositoryPreviewPage::class,
            AddGithubConnectingPage::class,
        ];
    }

    #[Override]
    public function recordTypes(): array
    {
        return [
            'integration' => IntegrationAccount::class,
        ];
    }

    #[Override]
    public function searchProvider(): SearchProvider
    {
        return new IntegrationSearch();
    }

    #[Override]
    public function settings(): array
    {
        return [];
    }

    #[Override]
    public function states(): array
    {
        return [];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(new NavigationItem('integrations.index', __('integrations.navigation.label'), Icon::Connections, section: NavigationSection::Projects, position: 30));
    }

    #[Override]
    public function setupOptions(): array
    {
        return [
            GithubSetupOption::class,
        ];
    }

    #[Override]
    public function readerExtensions(): array
    {
        return [
            RepositoryImportReaderExtension::class,
            AccountRecipientReaderExtension::class,
        ];
    }

    #[Override]
    public function scheduledJobs(): array
    {
        return [
            ScheduledJob::from(['job' => ResumeCloneWork::class, 'minutes' => 1]),
        ];
    }

    #[Override]
    public function menuExtensions(): array
    {
        return [
            RecloneMenuExtension::class,
            PublishProjectMenuExtension::class,
        ];
    }

    #[Override]
    public function releaseValidators(): array
    {
        return [
            ServiceFileValidator::class,
        ];
    }

    #[Override]
    public function runningWorkSources(): array
    {
        return [
            RunningCloneWork::class,
        ];
    }
}
