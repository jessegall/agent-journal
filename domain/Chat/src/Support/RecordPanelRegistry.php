<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\JournalClass;
use App\Engine\Options\Option;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use App\Http\Screens\Attributes\ChildAddress;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\SharedTab;
use App\Http\Screens\Data\ChildScreenTabData;
use Domain\Chat\Attributes\ListsRecords;
use Domain\Chat\Data\RecordAddressData;
use Domain\Chat\Data\RecordCardData;
use Domain\Chat\Http\Layouts\ChatRecordPanelPageLayout;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Str;

/**
 * The tabs the domains add beside a chat for their records, and the address a record opens at in the panel.
 */
#[Scoped]
final readonly class RecordPanelRegistry
{
    /**
     * What stands at the end of an address in place of the id of a record.
     */
    private const string ANY_RECORD = 'record';

    /**
     * The tab each route opens, as its list or with one of its records.
     *
     * @var array<string, class-string>
     */
    private array $listPages;

    /**
     * The route that opens one record in the panel, by the class of the record.
     *
     * @var array<class-string, string>
     */
    private array $recordRoutes;

    public function __construct(Journal $journal, private RecordTypeRegistry $records)
    {
        $recordPages = $journal->pages()->implementing(ChatRecordPanelPageLayout::class)->all();

        $this->listPages = self::listPagesOf($recordPages);
        $this->recordRoutes = self::recordRoutesOf($recordPages);
    }

    /**
     * The page of each list, by its own route and by the route of a record beside it.
     *
     * @param  list<JournalClass<ChatRecordPanelPageLayout>>  $recordPages
     * @return array<string, class-string>
     */
    private static function listPagesOf(array $recordPages): array
    {
        $listPages = [];

        foreach ($recordPages as $recordPage) {
            $listPage = $recordPage->attribute(SharedTab::class)->sibling;

            $listPages[ChildScreen::of($listPage)->route] = $listPage;
            $listPages[$recordPage->attribute(ChildAddress::class)->name] = $listPage;
        }

        return $listPages;
    }

    /**
     * The route that shows one record beside the chat, by its model.
     *
     * @param  list<JournalClass<ChatRecordPanelPageLayout>>  $recordPages
     * @return array<class-string, string>
     */
    private static function recordRoutesOf(array $recordPages): array
    {
        $recordRoutes = [];

        foreach ($recordPages as $recordPage) {
            $listPage = $recordPage->attribute(SharedTab::class)->sibling;

            $recordRoutes[ListsRecords::of($listPage)->model] = $recordPage->attribute(ChildAddress::class)->name;
        }

        return $recordRoutes;
    }

    /**
     * The tab the route opens, as its list or with one of its records; none for a route of any other page.
     *
     * @param  string  $route
     * @return Option<class-string>
     */
    public function listPageOfRoute(string $route): Option
    {
        return Option::fromArraysValue($this->listPages, $route);
    }

    /**
     * The address that opens the record in the panel of the chat, without the host, as each reader has the journal open at
     * an address of its own; none for a record no domain gives a tab.
     *
     * @param  string  $inboxId
     * @param  RecordReference  $record
     * @return Option<string>
     */
    public function addressOf(string $inboxId, RecordReference $record): Option
    {
        $parameters = [
            'inbox' => $inboxId,
            'record' => $record->id,
        ];

        return $this->records->findClassOf($record->type)
            ->flatMap(Option::fromArraysValue($this->recordRoutes, ?))
            ->map(route(?, $parameters, absolute: false));
    }

    /**
     * The cards as a chat shows them, in its text and docked alike: each opens its record in the panel of the chat, or on
     * its own page where no domain gives the record a tab.
     *
     * @param  string  $inboxId
     * @param  array<string, RecordCardData>  $cards  by the reference of their record
     * @return array<string, RecordCardData>
     */
    public function openingBeside(string $inboxId, array $cards): array
    {
        $opening = [];

        foreach ($cards as $reference => $card) {
            $opening[$reference] = $this->addressOf($inboxId, RecordReference::fromText($reference))
                ->map($card->withHref(...))
                ->getOrElse($card);
        }

        return $opening;
    }

    /**
     * The addresses of each sort of record that opens beside the chat, for those whose tab is among the given ones.
     *
     * @param  string  $inboxId
     * @param  list<ChildScreenTabData>  $tabs
     * @return list<RecordAddressData>
     */
    public function addressesIn(string $inboxId, array $tabs): array
    {
        $tabKeys = array_column($tabs, 'key');
        $addresses = [];

        foreach (array_unique($this->listPages) as $listPage) {
            if (in_array(ChildScreen::of($listPage)->key, $tabKeys, true)) {
                $addresses[] = $this->addressesOf($inboxId, ListsRecords::of($listPage));
            }
        }

        return $addresses;
    }

    /**
     * The start of both addresses of the records a tab lists.
     */
    private function addressesOf(string $inboxId, ListsRecords $listed): RecordAddressData
    {
        $parameters = [
            'inbox' => $inboxId,
            'record' => self::ANY_RECORD,
        ];

        $own = route($listed->route, self::ANY_RECORD, absolute: false);
        $beside = route($this->recordRoutes[$listed->model], $parameters, absolute: false);

        return RecordAddressData::from([
            'ownStart' => Str::chopEnd($own, self::ANY_RECORD),
            'besideStart' => Str::chopEnd($beside, self::ANY_RECORD),
        ]);
    }
}
