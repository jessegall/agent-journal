<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Layouts;

use App\Http\Data\PageComponentData;
use App\Http\Data\PageDialogData;
use App\Http\Pages\Contracts\RedirectingPage;
use App\Http\Pages\Setups\Data\SetupActionData;
use App\Http\Pages\Setups\Data\SetupOptionData;
use App\Http\Pages\Setups\Data\SetupStepLayoutData;
use App\Http\Pages\Setups\SingleWayRedirection;
use App\Http\Requests\Setup\SetupStepRequest;
use Override;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * A step of adding a project, shown in the add project dialog over the list of projects: the step's title, line, cards
 * and buttons as a setup step has them, drawn by the step's own component, which the setup draws too. Any domain that
 * offers a way to connect a project adds its steps as pages that extend this one.
 */
abstract class AddProjectStepPageLayout extends ProjectsPageLayout implements RedirectingPage
{
    #[Hidden, FromContainer(SetupStepRequest::class)]
    public SetupStepRequest $stepRequest;

    /**
     * The name of the dialog every step shows in.
     */
    private const string STEP_DIALOG = 'projects.add.step';

    /**
     * The step dialog component.
     */
    private const string STEP_DIALOG_COMPONENT = 'components/project/AddProjectStepDialog';

    /**
     * The step's title, line, cards and buttons, as a setup step has them.
     */
    #[Computed]
    public ClosureLazy|SetupStepLayoutData $layout {
        get => Lazy::closure($this->buildLayout(...));
    }

    /**
     * The component that draws the step inside the dialog.
     */
    #[Computed]
    public ClosureLazy|PageComponentData $stepComponent {
        get => Lazy::closure($this->stepComponentOf(...));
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
        $redirection = new SingleWayRedirection($this->stepOptions(), $this->stepPrimary(), new Some($this->stepBack()), $isBackVisit);

        return $redirection->address();
    }

    /**
     * The path of the component that draws the step, from the resources/js folder of the page's domain.
     */
    abstract protected function stepComponentPath(): string;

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
     * The dialogs of every projects page, and the one the step shows in.
     */
    #[Override]
    protected function dialogs(): array
    {
        $step = PageDialogData::onPage(self::class, self::STEP_DIALOG_COMPONENT, self::STEP_DIALOG, []);

        return [
            ...parent::dialogs(),
            $step,
        ];
    }

    /**
     * The page opens with the step's dialog.
     */
    #[Override]
    protected function shownDialog(): Option
    {
        return new Some(self::STEP_DIALOG);
    }

    /**
     * The component that draws the step, from the page's own domain.
     */
    private function stepComponentOf(): PageComponentData
    {
        return PageComponentData::ofPage(static::class, $this->stepComponentPath());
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
