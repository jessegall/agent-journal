<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages\Setups;

use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Middleware\RecordSetupStep;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Projects\Contracts\SetupOptionReader;
use Domain\Projects\Http\Requests\SetupConnectRequest;
use Domain\Projects\Models\Project;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The project setup's first stage: where the project is, with one card for each way a domain offers to connect one.
 */
#[TypeScript]
#[Route('/setup/connect', 'setup.connect', [RecordSetupStep::class])]
#[PageRequest(SetupConnectRequest::class)]
final class ConnectProjectSetupPage extends SetupStepPageLayout
{
    #[Hidden, FromContainer(SetupOptionReader::class)]
    public SetupOptionReader $ways;

    #[Override]
    public function component(): string
    {
        return 'setups/Connect';
    }

    #[Override]
    public function title(): string
    {
        if (Project::query()->exists()) {
            return __('projects.pages.setups.connect.title.connect_another_project');
        }

        return __('projects.pages.setups.connect.title.connect_a_project');
    }

    #[Override]
    protected function line(): string
    {
        return __('projects.pages.setups.connect.line');
    }

    #[Override]
    protected function options(): array
    {
        return $this->ways->options();
    }
}
