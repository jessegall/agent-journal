<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use App\Engine\Reflection\Reflector;
use App\Http\Screens\Contracts\ChildScreenRegistry;
use Domain\Chat\Http\Layouts\ChatPanelPageLayout;
use Domain\Chat\Http\Layouts\ChatRecordsPanelPageLayout;
use Domain\Chat\Resources\DockItemResource;

/**
 * The tabs the domains add beside a chat for their docked records, and the address a docked card opens in the panel.
 */
final readonly class RecordPanelRegistry
{
    public function __construct(private ChildScreenRegistry $screens, private RecordTypeRegistry $records) {}

    /**
     * The tab the route opens; none for a route of any other page.
     *
     * @param  string  $route
     * @return Option<class-string<ChatRecordsPanelPageLayout>>
     */
    public function listPageOfRoute(string $route): Option
    {
        foreach ($this->listPages() as $page) {
            if ($page::route() === $route) {
                return new Some($page);
            }
        }

        return None::create();
    }

    /**
     * The address that opens the docked record in the panel of its chat; none for a record no domain gives a tab.
     *
     * @param  DockItemResource  $item
     * @return Option<string>
     */
    public function addressOf(DockItemResource $item): Option
    {
        $record = RecordReference::fromText($item->record);

        foreach ($this->records->findClassOf($record->type) as $class) {
            foreach ($this->listPages() as $page) {
                if ($page::recordClass() === $class) {
                    $parameters = [
                        'inbox' => $item->inboxId,
                        'dock' => $item->id,
                    ];

                    return new Some(route($page::recordPage()::route(), $parameters));
                }
            }
        }

        return None::create();
    }

    /**
     * The tabs beside a chat that list a domain's docked records.
     *
     * @return list<class-string<ChatRecordsPanelPageLayout>>
     */
    private function listPages(): array
    {
        $pages = [];

        foreach ($this->screens->childrenOf(ChatPanelPageLayout::class) as $page) {
            if (Reflector::isStrictSubtype($page, ChatRecordsPanelPageLayout::class)) {
                $pages[] = $page;
            }
        }

        return $pages;
    }
}
