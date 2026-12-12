<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages\Setups;

use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Support\SetupOptionReader;
use Domain\Projects\Models\Project;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The project setup's first stage: where the project is, with one card for each way a domain offers to connect one.
 */
#[TypeScript]
final class ConnectProjectSetupPage extends SetupStepPageLayout
{
    #[Hidden, FromContainer(SetupOptionReader::class)]
    public SetupOptionReader $ways;

    /**
     * The step under the domain's setup pages.
     */
    public function component(): string
    {
        return 'setups/Connect';
    }

    protected function title(): string
    {
        if (Project::query()->exists()) {
            return 'Connect another project';
        }

        return 'Connect a project';
    }

    protected function line(): string
    {
        return 'Where is your project?';
    }

    protected function options(): array
    {
        return $this->ways->options();
    }
}
