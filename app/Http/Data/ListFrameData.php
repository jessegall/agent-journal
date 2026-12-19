<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\Builders\ListFrameDataBuilder;
use App\Http\Menus\Data\MenuData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a list page shows around its items: its title, its actions and views, a note, the notice of a list a filter or
 * search left empty, and the components it names for its items and for the record beside the list.
 */
#[Buildable]
#[TypeScript]
final class ListFrameData extends JournalData
{
    use ListFrameDataBuilder;

    /**
     * @param  string  $title
     * @param  PageActionSetData  $actions
     * @param  list<PageLinkData>  $views
     * @param  Option<string>  $note
     * @param  PageNoticeData  $empty
     * @param  PageComponentData|Optional  $itemComponent
     * @param  PageComponentData|Optional  $slotComponent
     * @param  PageComponentData|Optional  $topComponent  what the page shows above its items
     * @param  PhoneTabsData|Optional  $phoneTabs
     * @param  list<CreationFormData>  $forms
     * @param  list<PageDialogData>  $dialogs
     * @param  bool  $isListHidden
     * @param  Option<MenuData>  $menu
     */
    public function __construct(
        public readonly string $title,
        public readonly PageActionSetData $actions,
        #[DataCollectionOf(PageLinkData::class)]
        public readonly array $views,
        public readonly Option $note,
        public readonly PageNoticeData $empty,
        public readonly PageComponentData|Optional $itemComponent,
        public readonly PageComponentData|Optional $slotComponent,
        public readonly PageComponentData|Optional $topComponent,
        public readonly PhoneTabsData|Optional $phoneTabs,
        #[DataCollectionOf(CreationFormData::class)]
        public readonly array $forms,
        #[DataCollectionOf(PageDialogData::class)]
        public readonly array $dialogs,
        public readonly bool $isListHidden = false,
        public readonly Option $menu = new None(),
    ) {}
}
