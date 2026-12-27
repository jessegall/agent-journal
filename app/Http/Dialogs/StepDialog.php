<?php

declare(strict_types=1);

namespace App\Http\Dialogs;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Attributes\DialogComponent;
use App\Http\Attributes\StepComponent;
use App\Http\Data\StepProgressData;
use App\Http\Dialogs\Exceptions\StepComponentMissing;
use Spatie\LaravelData\Attributes\Computed;

/**
 * One step of a dialog of several: the steps share one frame, so going on swaps only what stands in it. Each names the
 * component that draws it and the values that component is given.
 */
#[DialogComponent('components/dialog/StepDialog')]
abstract class StepDialog extends DialogObject
{
    /**
     * The dialog's title, the same on each step.
     */
    #[Computed]
    public string $dialogTitle {
        get => $this->title();
    }

    /**
     * The component that draws the step.
     */
    #[Computed]
    public PageComponentData $step {
        get {
            $named = PageComponentData::namedBy(static::class, StepComponent::class);

            return $named->getOrThrow(StepComponentMissing::of(static::class));
        }
    }

    /**
     * The step shown of how many; none for a dialog that does not count its steps.
     *
     * @var Option<StepProgressData>
     */
    #[Computed]
    public Option $shownStep {
        get => $this->stepProgress();
    }

    /**
     * What the page behind is opened with once the dialog closes; empty unless the dialog made something to show.
     *
     * @var array<string, string>
     */
    #[Computed]
    public array $closeValues {
        get => $this->valuesOnClose();
    }

    /**
     * The dialog's title.
     */
    abstract protected function title(): string;

    /**
     * The step shown of how many.
     *
     * @return Option<StepProgressData>
     */
    protected function stepProgress(): Option
    {
        return new None();
    }

    /**
     * What the page behind is opened with once the dialog closes.
     *
     * @return array<string, string>
     */
    protected function valuesOnClose(): array
    {
        return [];
    }
}
