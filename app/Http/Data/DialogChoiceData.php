<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Http\Pages\Setups\Data\SetupOptionData;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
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
        get => __('core.dialog_choice.close_label');
    }

    /**
     * @param  string  $line
     * @param  list<SetupOptionData>  $options
     */
    public function __construct(
        public readonly string $line,
        #[DataCollectionOf(SetupOptionData::class)]
        public readonly array $options,
    ) {}
}
