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

/**
 * The tabs the domains add beside a chat for their records, and the address a record opens at in the panel.
 */
final readonly class RecordPanelRegistry
{
    public function __construct(private ChildScreenRegistry $screens, private RecordTypeRegistry $records) {}

    /**
     * The tab the route opens, as its list or with one of its records; none for a route of any other page.
     *
     * @param  string  $route
     * @return Option<class-string<ChatRecordsPanelPageLayout>>
     */
    public function listPageOfRoute(string $route): Option
    {
        foreach ($this->listPages() as $page) {
            if (in_array($route, [$page::route(), $page::recordPage()::route()], true)) {
                return new Some($page);
            }
        }

        return None::create();
    }

    /**
     * The address that opens the record in the panel of the chat; none for a record no domain gives a tab.
     *
     * @param  string  $inboxId
     * @param  RecordReference  $record
     * @return Option<string>
     */
    public function addressOf(string $inboxId, RecordReference $record): Option
    {
        foreach ($this->records->findClassOf($record->type) as $class) {
            foreach ($this->listPages() as $page) {
                if ($page::recordClass() === $class) {
                    $parameters = [
                        'inbox' => $inboxId,
                        'record' => $record->id,
                    ];

                    return new Some(route($page::recordPage()::route(), $parameters));
                }
            }
        }

        return None::create();
    }

    /**
     * The tabs beside a chat that list a domain's records.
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
