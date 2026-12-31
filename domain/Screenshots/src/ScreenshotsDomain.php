<?php

declare(strict_types=1);

namespace Domain\Screenshots;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Screenshots\Commands\FinishBrowserInstall\FinishBrowserInstallCommand;
use Domain\Screenshots\Commands\InstallBrowser\InstallBrowserCommand;
use Domain\Screenshots\Commands\RequestBrowser\RequestBrowserCommand;
use Domain\Screenshots\Commands\TakeScreenshots\TakeScreenshotsCommand;
use Domain\Screenshots\Http\BrowserInstallCard;
use Domain\Screenshots\Mcp\Tools\CreateScreenshotsTool;
use Domain\Screenshots\Models\BrowserInstall;
use Domain\Screenshots\States\ScreenshotsRootState;
use Domain\Screenshots\Support\ContainerPages;
use Domain\Screenshots\Support\WaitingBrowserSource;
use Domain\Screenshots\Support\WrittenPages;
use Override;

/**
 * The Screenshots domain: pictures of pages, taken in a browser its user installs.
 */
#[Registers(
    models: ['browser_install' => BrowserInstall::class],
    tools: [CreateScreenshotsTool::class],
    commands: [
        RequestBrowserCommand::class,
        InstallBrowserCommand::class,
        FinishBrowserInstallCommand::class,
        TakeScreenshotsCommand::class,
    ],
    states: [ScreenshotsRootState::class],
    extensions: [BrowserInstallCard::class, WaitingBrowserSource::class, WrittenPages::class, ContainerPages::class],
)]
final readonly class ScreenshotsDomain implements Domain
{
    #[Override]
    public function title(): string
    {
        return __('screenshots.domain.title');
    }

    #[Override]
    public function description(): string
    {
        return __('screenshots.domain.description');
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [AgentsDomain::class, InboxesDomain::class],
            optional: [ChatDomain::class],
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
        return [];
    }

    #[Override]
    public function settings(): array
    {
        return [];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of();
    }
}
