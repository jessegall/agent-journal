<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Layouts;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Layouts\DialogPageLayout;
use App\Http\Pages\Contracts\RedirectingPage;
use App\Http\Pages\Setups\Data\SetupActionData;
use App\Http\Pages\Setups\Data\SetupOptionData;
use App\Http\Pages\Setups\Data\SetupStepLayoutData;
use App\Http\Pages\Setups\SingleWayRedirection;
use App\Http\Requests\Setup\SetupStepRequest;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * A step of adding a project, a dialog over the page it was opened from: the step's title, line, cards and buttons as a
 * setup step has them, drawn by the step's own component, which the setup draws too. Any domain that offers a way to
 * connect a project adds its steps as pages that extend this one.
 */
abstract class AddProjectStepPageLayout extends DialogPageLayout implements RedirectingPage
{
    #[Hidden, FromContainer(SetupStepRequest::class)]
    public SetupStepRequest $stepRequest;

    /**
     * The step's title, line, cards and buttons, as a setup step has them.
     */
    #[Computed]
    public ClosureLazy|SetupStepLayoutData $layout {
        get => Lazy::closure($this->buildLayout(...));
    }

    /**
     * The only way on when the step has no button of its own and one card with an address; going back, the step's back address.
     *
     * @return Option<string>
     */
    #[Override]
    public function redirection(): Option
    {
        $isBackVisit = $this->stepRequest->isBackVisit();

        $redirection = new SingleWayRedirection(
            $this->stepOptions(),
            $isBackVisit,
            $this->stepPrimary(),
            new Some($this->stepBack()),
        );

        return $redirection->address();
    }

    /**
     * The add project dialog's title.
     */
    #[Override]
    protected function dialogTitle(): string
    {
        return __('projects.add_project_dialog.title');
    }

    /**
     * Where Close goes when the step was opened on its own: the projects.
     */
    #[Override]
    protected function closeHref(): string
    {
        return route('projects.index');
    }

    /**
     * The step's heading.
     */
    abstract protected function stepTitle(): string;

    /**
     * The line under the step's heading.
     */
    abstract protected function stepLine(): string;

    /**
     * The address Back goes to; the ways to add a project unless the step names another.
     */
    protected function stepBack(): string
    {
        return route('projects.add');
    }

    /**
     * The button that goes on; none for a step that only offers cards.
     *
     * @return Option<SetupActionData>
     */
    protected function stepPrimary(): Option
    {
        return None::create();
    }

    /**
     * One card per way on.
     *
     * @return list<SetupOptionData>
     */
    protected function stepOptions(): array
    {
        return [];
    }

    /**
     * Whether the step stands centred, as a last step does.
     */
    protected function isStepCentred(): bool
    {
        return false;
    }

    /**
     * Whether the step ends adding the project and shows the success mark above its heading.
     */
    protected function isStepFinished(): bool
    {
        return false;
    }

    /**
     * The step's title, line, cards and buttons.
     */
    private function buildLayout(): SetupStepLayoutData
    {
        $primary = $this->stepPrimary()->getOrElse(Optional::create());
        $back = SetupActionData::back($this->stepBack());

        return SetupStepLayoutData::ofStep(
            $this->stepTitle(),
            $this->stepLine(),
            $back,
            $primary,
            $this->stepOptions(),
            $this->isStepCentred(),
            isWide: false,
            isFinished: $this->isStepFinished(),
        );
    }
}
