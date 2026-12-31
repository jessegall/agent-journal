<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages\Setups;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\NextStepData;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Middleware\RecordSetupStep;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Projects\Contracts\SetupOptionReader;
use Domain\Projects\Data\SetupProjectData;
use Domain\Projects\Http\Requests\SetupConnectRequest;
use Domain\Projects\Models\Project;
use Domain\Projects\Support\TerminalChatReader;
use Illuminate\Routing\Router;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The project setup's first stage: where the code is, with one card for each way a domain offers in the setup.
 */
#[TypeScript]
#[Route('/setup/connect', 'setup.connect', [RecordSetupStep::class])]
#[PageRequest(SetupConnectRequest::class)]
final class ConnectProjectSetupPage extends SetupStepPageLayout
{
    #[Hidden, FromContainer(SetupOptionReader::class)]
    public SetupOptionReader $ways;

    /**
     * Where an empty project is made.
     */
    #[Computed]
    public ClosureLazy|string $createHref {
        get => Lazy::closure(static fn (): string => route('projects.new.store'));
    }

    /**
     * The name an empty project gets, which can be changed later.
     */
    #[Computed]
    public ClosureLazy|string $emptyProjectName {
        get => Lazy::closure(static fn (): string => __('projects.setup.new_project_name'));
    }

    /**
     * Where the step goes once the empty project is made.
     */
    #[Computed]
    public ClosureLazy|NextStepData $createdStep {
        get => Lazy::closure(fn (): NextStepData => NextStepData::at($this->stageAfter()));
    }

    /**
     * Where code at another Git address goes.
     */
    #[Computed]
    public ClosureLazy|string $otherAddressNote {
        get => Lazy::closure(static fn (): string => __('projects.pages.setups.connect.other_address_note'));
    }

    #[Hidden, FromContainer(TerminalChatReader::class)]
    public TerminalChatReader $terminalChats;

    #[Hidden, FromContainer(Router::class)]
    public Router $router;

    /**
     * A setup left halfway in the terminal goes on there while no chat has opened since its command was given.
     */
    #[Override]
    public function redirection(): Option
    {
        if ($this->isWaitingOnTerminal()) {
            return new Some(route('setup.connect.local'));
        }

        return parent::redirection();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function component(): string
    {
        return 'setups/Connect';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('projects.pages.setups.connect.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function line(): string
    {
        return '';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function back(): Option
    {
        return new Some(route('setup.done', absolute: false));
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
     * {@inheritDoc}
     */
    #[Override]
    protected function options(): array
    {
        return $this->ways->options();
    }

    /**
     * Whether the setup made a project for the terminal's command and no terminal started a chat since.
     */
    private function isWaitingOnTerminal(): bool
    {
        if (! $this->router->has('setup.connect.local')) {
            return false;
        }

        return SetupProjectData::fromSession($this->request->session())
            ->flatMap(static fn (SetupProjectData $kept): Option => Project::findById($kept->projectId))
            ->filter(fn (Project $project): bool => $this->terminalChats->inboxIdOf($project)->isEmpty())
            ->isDefined();
    }
}
