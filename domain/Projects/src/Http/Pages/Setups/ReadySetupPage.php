<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages\Setups;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Setups\SetupRegistry;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Middleware\RecordSetupStep;
use App\Http\Pages\Setups\Data\SetupActionData;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Projects\Http\Requests\SetupReadyRequest;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The setup's last step: the journal is ready, and more projects can be added from Projects.
 */
#[TypeScript]
#[Route('/setup/ready', 'setup.ready', [RecordSetupStep::class])]
#[PageRequest(SetupReadyRequest::class)]
final class ReadySetupPage extends SetupStepPageLayout
{
    /**
     * Where Finish setup posts the welcome setup's completion.
     */
    #[Computed]
    public ClosureLazy|string $nextHref {
        get => Lazy::closure(fn (): string => route('setups.update', SetupRegistry::WELCOME));
    }

    #[Override]
    public function component(): string
    {
        return 'setups/Ready';
    }

    #[Override]
    public function title(): string
    {
        return __('projects.pages.setups.ready.title');
    }

    #[Override]
    protected function line(): string
    {
        return __('projects.pages.setups.ready.line');
    }

    #[Override]
    protected function primary(): Option
    {
        return new Some(SetupActionData::from(['label' => __('projects.pages.setups.ready.primary.label')]));
    }

    #[Override]
    protected function isCentred(): bool
    {
        return true;
    }

    #[Override]
    protected function isFinished(): bool
    {
        return true;
    }
}
