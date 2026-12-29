<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\Builders\EditorTextDataBuilder;
use App\Http\Menus\Contracts\Contextual;
use App\Http\Menus\Data\MenuReferenceData;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One text as its full page shows it: its title, its Markdown, who changed it last and when, and where it is saved. A text
 * without an address to save at is only read.
 */
#[Buildable]
#[TypeScript]
final class EditorTextData extends JournalData implements Contextual
{
    use EditorTextDataBuilder;

    /**
     * What stands in place of a title that is not written yet.
     */
    #[Computed]
    public string $titlePlaceholder {
        get => __('core.editor.title_placeholder');
    }

    /**
     * What stands in place of a text that is not written yet.
     */
    #[Computed]
    public string $bodyPlaceholder {
        get => __('core.editor.body_placeholder');
    }

    /**
     * @param  string  $key  the record and the version that are shown
     * @param  string  $title
     * @param  string  $shownTitle  the title, or what stands for it while there is none
     * @param  string  $titleName  the name the title is saved under, such as name for a skill
     * @param  Option<int>  $titleLimit  the most characters a title that can be saved holds
     * @param  string  $body
     * @param  int  $textVersion
     * @param  string  $authorName
     * @param  string  $authorLine
     * @param  Option<string>  $authorTime  the moment that stands behind the line, as the reader's own clock has it
     * @param  Option<string>  $saveHref
     * @param  Option<string>  $filesHref  where a picture or file for the text is sent
     * @param  Option<MenuReferenceData>  $contextMenu
     * @param  Option<PageActionData>  $primaryAction  such as Publish
     * @param  array<string, string>  $placeholders  what can be written between {{ and }}, with what stands there later
     * @param  array<string, RecordNameData>  $recordNames  what stands in the text for each record it names by its id
     * @param  Option<string>  $previousBody  the text before this version, to mark what the version changed
     * @param  bool  $isTitleFixed  whether only the body can be written, such as for a text the journal names
     */
    public function __construct(
        public readonly string $key,
        public readonly string $title,
        public readonly string $shownTitle,
        public readonly string $titleName,
        public readonly Option $titleLimit,
        public readonly string $body,
        public readonly int $textVersion,
        public readonly string $authorName,
        public readonly string $authorLine,
        public readonly Option $authorTime,
        public readonly Option $saveHref,
        public readonly Option $filesHref,
        public readonly Option $contextMenu,
        public readonly Option $primaryAction,
        public readonly array $placeholders,
        #[LiteralTypeScriptType('Record<string, RecordNameData>')]
        public readonly array $recordNames,
        public readonly Option $previousBody,
        public readonly bool $isTitleFixed = false,
    ) {}
}
