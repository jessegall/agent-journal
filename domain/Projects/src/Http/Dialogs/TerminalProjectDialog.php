<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Dialogs;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\StepComponent;
use App\Http\Data\StepProgressData;
use Domain\Chat\ChatDomain;
use Domain\Projects\Data\LocalChatStartData;
use Domain\Projects\Http\LocalChatStart;
use Illuminate\Http\Request;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The add project dialog's terminal step, as the setup's: one command to paste in the project's folder, which links it
 * and opens its first chat.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
#[StepComponent('components/setups/TerminalStep')]
final class TerminalProjectDialog extends AddProjectStepDialog
{
    #[Hidden, FromContainer(LocalChatStart::class)]
    public LocalChatStart $chatStart;

    #[Hidden, FromContainer(Request::class)]
    public Request $request;

    /**
     * The command, how far the folder and its chat are, read again as the terminal goes on.
     */
    #[Computed]
    public LiveProp|LocalChatStartData $startSection {
        get => DataResolver::liveReadWithLateSignals(
            fn (): LocalChatStartData => $this->chatStart->sectionAt($this->request, $this->pageBehind()),
            fn (): array => $this->chatStart->reloadSignals($this->request),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepProgress(): Option
    {
        return new Some(StepProgressData::from([
            'step' => 2,
            'count' => 2,
        ]));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepTitle(): string
    {
        return __('projects.pages.setups.terminal.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepLine(): string
    {
        return __('projects.pages.setups.terminal.line');
    }

    /**
     * The address of the page the dialog is open over.
     */
    private function pageBehind(): string
    {
        return $this->request->getPathInfo();
    }
}
