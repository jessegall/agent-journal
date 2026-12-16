<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Domains\RootModel;
use App\Engine\Records\RecordReference;
use App\Engine\Records\RecordTypeRegistry;
use App\Http\Data\ListPageItemData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\DockItemData;
use Domain\Chat\Http\Layouts\ChatRecordsPanelPageLayout;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Support\RecordPanelRegistry;
use Illuminate\Http\Request;
use Override;

/**
 * The records of the open tab's type docked in the chat, each opening in the panel.
 *
 * @implements PageResolver<list<ListPageItemData>>
 */
final readonly class DockedRecordsResolver implements PageResolver
{
    public function __construct(
        private ChatRequest $chat,
        private Request $request,
        private RecordPanelRegistry $panels,
        private RecordTypeRegistry $records,
        private DockItemCardReader $cards,
    ) {}

    /**
     * The docked records of the tab, in the order the dock shows them.
     *
     * @return list<ListPageItemData>
     */
    #[Override]
    public function resolve(): array
    {
        $route = $this->request->route();
        $routeName = (string) $route?->getName();

        return $this->panels->listPageOfRoute($routeName)->map($this->itemsOfPage(...))->getOrElse([]);
    }

    /**
     * The tab's docked records as list items.
     *
     * @param  class-string<ChatRecordsPanelPageLayout>  $page
     * @return list<ListPageItemData>
     */
    private function itemsOfPage(string $page): array
    {
        $inboxId = $this->chat->recordId();
        $docked = DockItem::query()->openIn($inboxId)->inShownOrder()->get()->all();
        $ofPage = array_filter($docked, fn (DockItem $item): bool => $this->isOfClass($item, $page::recordClass()));

        return array_map(self::listItemOf(...), $this->cards->itemsOf($ofPage));
    }

    /**
     * Whether the docked item holds a record of the class.
     *
     * @param  class-string<RootModel>  $class
     */
    private function isOfClass(DockItem $item, string $class): bool
    {
        $type = RecordReference::fromText($item->record)->type;

        return $this->records->findClassOf($type)->select($class)->isDefined();
    }

    /**
     * The docked record as a line of the tab: its title, what it is, and the address that opens it in the panel.
     */
    private static function listItemOf(DockItemData $item): ListPageItemData
    {
        return ListPageItemData::from([
            'key' => $item->key,
            'label' => $item->card->title,
            'line' => $item->card->label,
            'href' => $item->card->href,
            'icon' => $item->card->icon,
        ]);
    }
}
