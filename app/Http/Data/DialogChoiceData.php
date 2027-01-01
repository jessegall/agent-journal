<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Http\Pages\Setups\Data\SetupOptionData;
use App\Http\Pages\Setups\Data\SetupStepLayoutData;
use App\Engine\Options\Some;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A line with a card for each choice, as a dialog page shows it.
 */
#[TypeScript]
final class DialogChoiceData extends JournalData
{
    /**
     * The label of the button that closes the dialog.
     */
    #[Computed]
    public string $closeLabel {
        get => __('core.frontend.words.cancel');
    }

    public function __construct(
        public readonly SetupStepLayoutData $layout,
    ) {}

    /**
     * The title with its line and a card for each way on.
     *
     * @param  string  $heading
     * @param  string  $line
     * @param  list<SetupOptionData>  $options
     * @return self
     */
    public static function offering(string $heading, string $line, array $options): self
    {
        $none = Optional::create();

        $layout = SetupStepLayoutData::ofStep(
            $heading,
            new Some($line),
            $none,
            $none,
            $options,
            isCentred: false,
            isWide: false,
            isFinished: false,
        );

        return new self($layout);
    }
}
