<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\Builders\EditorTextDataBuilder;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One text as its full page shows it: its title, its Markdown, who changed it last and when, and where it is saved. A text
 * without an address to save at is only read.
 */
#[Buildable]
#[TypeScript]
final class EditorTextData extends JournalData
{
    use EditorTextDataBuilder;

    /**
     * @param  string  $key  the record and the version that are shown
     * @param  string  $title
     * @param  string  $shownTitle  the title, or what stands for it while there is none
     * @param  string  $titleName  the name the title is saved under, such as name for a skill
     * @param  string  $body
     * @param  int  $textVersion
     * @param  string  $authorName
     * @param  string  $authorLine
     * @param  Option<string>  $authorTime  the moment that stands behind the line, as the reader's own clock has it
     * @param  Option<string>  $saveHref
     * @param  Option<PageActionData>  $primaryAction  such as Publish
     * @param  array<string, RecordNameData>  $recordNames  what stands in the text for each record it names by its id
     * @param  Option<string>  $previousBody  the text before this version, to mark what the version changed
     * @param  EditorFieldsData  $fields  what stays the same while it is written, which its page sends once
     */
    public function __construct(
        #[Hidden]
        public readonly string $key,
        public readonly string $title,
        public readonly string $shownTitle,
        public readonly string $titleName,
        public readonly string $body,
        public readonly int $textVersion,
        public readonly string $authorName,
        public readonly string $authorLine,
        public readonly Option $authorTime,
        #[Hidden]
        public readonly Option $saveHref,
        public readonly Option $primaryAction,
        #[LiteralTypeScriptType('Record<string, RecordNameData>')]
        public readonly array $recordNames,
        public readonly Option $previousBody,
        #[Hidden]
        public readonly EditorFieldsData $fields = new EditorFieldsData(),
    ) {}

    /**
     * Which text this is and where it is saved, which its page sends beside it.
     */
    public function address(): EditorAddressData
    {
        return EditorAddressData::from([
            'key' => $this->key,
            'saveHref' => $this->saveHref,
        ]);
    }
}
