<?php

declare(strict_types=1);

namespace App\Http\Dialogs;

use App\Http\Attributes\StepComponent;
use App\Http\Data\DialogChoiceData;
use App\Http\Pages\Setups\Data\SetupOptionData;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * The first step of a dialog of several: a title and a card for each way on.
 */
#[StepComponent('components/dialog/DialogChoice')]
abstract class ChoiceDialog extends StepDialog
{
    /**
     * The title, the line under it and the cards.
     */
    #[Computed]
    public ClosureLazy|DialogChoiceData $choice {
        get => Lazy::closure($this->offered(...));
    }

    /**
     * The title above the cards.
     */
    abstract protected function heading(): string;

    /**
     * The line under the title.
     */
    abstract protected function line(): string;

    /**
     * One card per way on.
     *
     * @return list<SetupOptionData>
     */
    abstract protected function options(): array;

    /**
     * The options with the words above them.
     */
    private function offered(): DialogChoiceData
    {
        return DialogChoiceData::offering($this->heading(), $this->line(), $this->options());
    }
}
