<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Engine\Data\PageComponentData;
use App\Engine\Records\RecordReference;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\TextWordsOfferData;
use Domain\Tasks\Http\Dialogs\NewTaskDialog;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the button under chosen words of a text needs to make a task of them.
 */
#[TypeScript]
final class TextTaskOfferData extends TextWordsOfferData
{
    /**
     * @param  PageComponentData  $component
     * @param  DialogReferenceData  $dialog
     * @param  string  $record  the record of the text, as a task names it
     */
    public function __construct(
        PageComponentData $component,
        public readonly DialogReferenceData $dialog,
        public readonly string $record,
    ) {
        parent::__construct($component);
    }

    /**
     * The offer on the text of the record.
     */
    public static function onRecord(RecordReference $record): self
    {
        $component = PageComponentData::ofPage(self::class, 'components/words/TextTaskOffer');

        return new self($component, DialogReferenceData::to(NewTaskDialog::class), $record->toText());
    }
}
