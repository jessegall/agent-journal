<?php

declare(strict_types=1);

namespace App\Http\Layouts;

use App\Http\Data\DialogChoiceData;
use App\Http\Pages\Setups\Data\SetupOptionData;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * A dialog page with a line and a card for each choice, which goes to its address.
 */
abstract class ChoiceDialogPageLayout extends DialogPageLayout
{
    /**
     * The line and its cards.
     */
    #[Computed]
    public ClosureLazy|DialogChoiceData $choice {
        get => Lazy::closure($this->buildChoice(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function bodyOwner(): string
    {
        return self::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function bodyPath(): string
    {
        return 'components/dialog/DialogChoice';
    }

    /**
     * The line above the cards.
     */
    abstract protected function line(): string;

    /**
     * One card for each choice, each with its address.
     *
     * @return list<SetupOptionData>
     */
    abstract protected function options(): array;

    /**
     * The line with its cards.
     */
    private function buildChoice(): DialogChoiceData
    {
        return DialogChoiceData::from([
            'line' => $this->line(),
            'options' => $this->options(),
        ]);
    }
}
