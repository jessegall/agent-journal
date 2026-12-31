<?php

declare(strict_types=1);

namespace App\Http\Examples;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Reflection\Reflector;
use App\Http\Data\ListLandingData;
use App\Http\Data\ListPageItemData;
use App\Http\Data\ListSectionData;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderAdditionData;
use App\Http\Data\ReaderSettingData;
use App\Http\Data\RecordActionsData;
use App\Http\Examples\Attributes\ExampleOf;
use App\Http\Examples\Contracts\PageExample;
use App\Http\Layouts\ListPageLayout;
use App\Http\Menus\RecordMenu;
use App\Http\Pages\PageObject;
use App\Http\Screens\Attributes\Route;
use Override;
use Spatie\LaravelData\Optional;

/**
 * The example of a list page: its made-up items, the landing page beside them, and the reader of each item that opens.
 * The page draws them as it draws its records.
 */
abstract class ListPageExample implements PageExample
{
    public function __construct(protected readonly ExampleAddress $address) {}

    /**
     * The items in their order, each with a key made by ExampleId and, on a page in sections, its section.
     *
     * @return list<ListPageItemData>
     */
    abstract public function items(): array;

    /**
     * What stands beside the items while none is open.
     */
    abstract public function landing(): ListLandingData;

    /**
     * The sections of a page whose items stand in no sections by a status; none for one list.
     *
     * @return list<ListSectionData>
     */
    public function sections(): array
    {
        return [];
    }

    /**
     * The component the page draws beside its items for one that is open; none for items that do not open.
     *
     * @return Option<PageComponentData>
     */
    public function reader(): Option
    {
        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function openedPage(): Option
    {
        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function openedKeys(): array
    {
        if ($this->openedPage()->isEmpty()) {
            return [];
        }

        return array_map(
            static fn (ListPageItemData $item): string => ExampleId::keyIn($item->key),
            $this->items(),
        );
    }

    /**
     * The values the page of one record adds to those of the list, for the record with the key.
     *
     * @param  string  $key
     * @return array<string, mixed>
     */
    protected function openedValues(string $key): array
    {
        return [];
    }

    /**
     * What stands around a made-up record on its page: its settings, its leading actions and what is said about it, with
     * nothing of the other domains.
     *
     * @param  string  $id
     * @param  RecordActionsData  $actions
     * @param  list<ReaderSettingData>  $settings
     * @param  ReaderAdditionData|Optional  $about
     * @return array<string, mixed>
     */
    final protected static function recordParts(
        string $id,
        RecordActionsData $actions,
        array $settings = [],
        ReaderAdditionData|Optional $about = new Optional(),
    ): array {
        $nothing = ReaderAdditionData::from();

        return [
            'recordSettings' => $settings,
            'recordActions' => RecordMenu::ofActions($id, $actions)->leadingActions(),
            'recordOwners' => $nothing,
            'recordAdditions' => $about instanceof Optional ? $nothing : $about,
            'recordMarks' => [],
            'recordComments' => $nothing,
        ];
    }

    /**
     * The values the page adds to those of every list page.
     *
     * @return array<string, mixed>
     */
    protected function ownValues(): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function values(PageObject $page, Option $opened): array
    {
        if (! $page instanceof ListPageLayout) {
            return $this->ownValues();
        }

        return [
            ...$page->exampleValues($this, $opened),
            ...$this->ownValues(),
            ...$opened->map($this->openedValues(...))->getOrElse([]),
        ];
    }

    /**
     * The address of the example with the record of the key open.
     */
    final public function hrefOf(string $key): string
    {
        $page = Reflector::of(static::class)->attribute(ExampleOf::class)->page;

        return $this->address->ofRecord(Reflector::of($page)->attribute(Route::class)->path, $key);
    }

    /**
     * An action that opens the record of the key.
     */
    final protected function open(string $label, string $key): PageActionData
    {
        return PageActionData::visit($label, $this->hrefOf($key));
    }
}
