<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages\Setups;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Attributes\DataResolver;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Middleware\RecordSetupStep;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Chat\ChatDomain;
use Domain\Projects\Data\LocalChatStartData;
use Domain\Projects\Http\LocalChatStart;
use Domain\Projects\Http\Requests\SetupConnectLocalRequest;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The setup's terminal step: one command to paste in the project's folder, which links it and opens its first chat.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
#[PageRequest(SetupConnectLocalRequest::class)]
#[Route('/setup/local', 'setup.connect.local', [RecordSetupStep::class])]
final class TerminalSetupPage extends SetupStepPageLayout
{
    #[Hidden, FromContainer(LocalChatStart::class)]
    public LocalChatStart $chatStart;

    /**
     * The command, how far the folder and its chat are, read again as the terminal goes on. The name is the one the
     * shared panel reads again.
     */
    #[Computed]
    public LiveProp|LocalChatStartData $startSection {
        get => DataResolver::liveReadWithLateSignals(
            fn (): LocalChatStartData => $this->chatStart->sectionAt($this->request, $this->address()),
            fn (): array => $this->chatStart->reloadSignals($this->request),
        );
    }

    /**
     * Where Back goes.
     */
    #[Computed]
    public ClosureLazy|string $backHref {
        get => Lazy::closure(static fn (): string => route('setup.done', absolute: false));
    }

    /**
     * Where Back withdraws the project whose folder was not linked.
     */
    #[Computed]
    public ClosureLazy|string $cancelHref {
        get => Lazy::closure(static fn (): string => route('setup.connect.local.destroy', absolute: false));
    }

    /**
     * What Back says.
     */
    #[Computed]
    public ClosureLazy|string $backLabel {
        get => Lazy::closure(static fn (): string => __('core.frontend.words.back'));
    }

    /**
     * The step under the domain's setup pages.
     */
    #[Override]
    public function component(): string
    {
        return 'setups/Terminal';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('projects.pages.setups.terminal.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function line(): string
    {
        return __('projects.pages.setups.terminal.line');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function isWide(): bool
    {
        return true;
    }

    /**
     * The address of this step.
     */
    private function address(): string
    {
        return route('setup.connect.local', absolute: false);
    }
}
