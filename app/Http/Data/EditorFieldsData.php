<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Menus\Contracts\Contextual;
use App\Http\Menus\Data\MenuReferenceData;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What stands around a text in its editor and stays the same while it is written: the words of its empty fields, what it
 * may hold, its menu and where its files are sent.
 */
#[TypeScript]
final class EditorFieldsData extends JournalData implements Contextual
{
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
     * @param  Option<int>  $titleLimit  the most characters a title that can be saved holds
     * @param  Option<string>  $filesHref  where a picture or file for the text is sent
     * @param  Option<MenuReferenceData>  $contextMenu
     * @param  array<string, string>  $placeholders  what can be written between {{ and }}, with what stands there later
     * @param  bool  $isTitleFixed  whether only the body can be written, such as for a text the journal names
     */
    public function __construct(
        public readonly Option $titleLimit = new None(),
        public readonly Option $filesHref = new None(),
        public readonly Option $contextMenu = new None(),
        public readonly array $placeholders = [],
        public readonly bool $isTitleFixed = false,
    ) {}
}
