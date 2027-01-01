<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Dialogs;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Attributes\DataResolver;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\StepProgressData;
use App\Http\Dialogs\StepDialog;
use App\Http\Pages\Setups\Data\SetupActionData;
use App\Http\Pages\Setups\Data\SetupOptionData;
use App\Http\Pages\Setups\Data\SetupStepLayoutData;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Optional;

/**
 * A step of adding a project: the step's title, line, cards and buttons as a
 * setup step has them, drawn by the step's own component, which the setup draws too. Any domain that offers a way to
 * connect a project adds its steps as dialogs that extend this one.
 */
abstract class AddProjectStepDialog extends StepDialog
{
    /**
     * The step's title, line, cards and buttons, as a setup step has them.
     */
    #[Computed]
    public LiveProp|SetupStepLayoutData $layout {
        get => DataResolver::liveReadOf($this->buildLayout(...), $this->layoutSignals());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepProgress(): Option
    {
        return new Some(StepProgressData::from([
            'step' => 3,
            'count' => 3,
        ]));
    }

    /**
     * The add project dialog's title.
     */
    #[Override]
    protected function title(): string
    {
        return __('projects.add_project_dialog.title');
    }

    /**
     * The step's heading.
     */
    abstract protected function stepTitle(): string;

    /**
     * The line under the step's heading; none for a step its heading says enough about.
     *
     * @return Option<string>|string
     */
    abstract protected function stepLine(): Option|string;

    /**
     * The step before this one; the ways to add a project unless the step names another.
     */
    protected function stepBack(): DialogReferenceData
    {
        return DialogReferenceData::to(AddProjectDialog::class);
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
     * The event groups after which the step is read again; none for one whose cards stay as they are.
     *
     * @return list<class-string>
     */
    protected function layoutSignals(): array
    {
        return [];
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
        $back = SetupActionData::backTo($this->stepBack());

        return SetupStepLayoutData::ofStep(
            $this->stepTitle(),
            $this->shownStepLine(),
            $back,
            $primary,
            $this->stepOptions(),
            $this->isStepCentred(),
            isWide: false,
            isFinished: $this->isStepFinished(),
        );
    }

    /**
     * The line of the step; a step may give it as a text.
     *
     * @return Option<string>
     */
    private function shownStepLine(): Option
    {
        $line = $this->stepLine();

        if (is_string($line)) {
            return new Some($line);
        }

        return $line;
    }
}
