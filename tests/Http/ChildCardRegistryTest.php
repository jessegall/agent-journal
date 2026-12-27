<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Presence\Events\PresenceEvent;
use App\Http\Screens\ChildCardRegistry;
use App\Http\Screens\ChildScreenRegistry;
use App\Http\Screens\Exceptions\ChildScreenRefused;
use Illuminate\Http\Request;
use Inertia\Support\Header;
use Tests\Fixtures\Screens\BoardCard;
use Tests\Fixtures\Screens\BoardGuestsCard;
use Tests\Fixtures\Screens\BoardNotesScreen;
use Tests\Fixtures\Screens\BoardOtherVisitorsCard;
use Tests\Fixtures\Screens\BoardPage;
use Tests\Fixtures\Screens\BoardVisitorsCard;
use Tests\Fixtures\Screens\CardBoardsDomain;
use Tests\Fixtures\Screens\TwinCardBoardsDomain;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChildCardRegistry::class)]
final class ChildCardRegistryTest extends EngineTestCase
{
    public function test_the_cards_of_a_page_come_out_in_their_order_and_are_no_tabs(): void
    {
        $this->runDomain(CardBoardsDomain::class);

        $badges = $this->domain(ChildCardRegistry::class)->badgesOf(BoardCard::class);

        $this->assertSame(['guests', 'visitors'], array_keys($badges));
        $this->assertSame(2, $badges['guests']->count);
        $this->assertSame(0, $badges['visitors']->count);

        $tabs = $this->domain(ChildScreenRegistry::class)->childrenOf(BoardPage::class);

        $this->assertSame([BoardNotesScreen::class], $tabs);
    }

    public function test_the_signals_of_the_cards_of_a_page_are_known_together(): void
    {
        $this->runDomain(CardBoardsDomain::class);

        $signals = $this->domain(ChildCardRegistry::class)->badgeSignalsOf(BoardCard::class);

        $this->assertSame([PresenceEvent::class], $signals);
    }

    public function test_only_the_cards_a_reload_names_are_read(): void
    {
        $this->runDomain(CardBoardsDomain::class);

        $contents = $this->domain(ChildCardRegistry::class)->contentsOf(BoardCard::class);

        $this->app->make(Request::class)->headers->set(Header::PARTIAL_ONLY, 'cards,'.BoardVisitorsCard::contentName());

        $this->assertSame(['visitors'], array_keys($contents()));
        $this->assertInstanceOf(BoardVisitorsCard::class, $contents()['visitors']);

        $this->app->make(Request::class)->headers->set(Header::PARTIAL_ONLY, 'cards');

        $this->assertSame([], $contents());
    }

    public function test_a_value_read_on_request_comes_only_with_a_reload_that_names_it(): void
    {
        $this->runDomain(CardBoardsDomain::class);

        $contents = $this->domain(ChildCardRegistry::class)->contentsOf(BoardCard::class);
        $headers = $this->app->make(Request::class)->headers;

        $headers->set(Header::PARTIAL_ONLY, BoardGuestsCard::contentName());

        $this->assertSame(['count' => 2], $contents()['guests']->toArray());

        $headers->set(Header::PARTIAL_ONLY, BoardGuestsCard::valueName('invitable'));

        $this->assertSame(['invitable'], array_keys($contents()['guests']->toArray()));
    }

    public function test_a_second_card_with_a_key_its_page_has_already_is_refused(): void
    {
        $this->runDomain(TwinCardBoardsDomain::class);

        $this->expectExceptionObject(
            ChildScreenRefused::sameKey(BoardVisitorsCard::class, BoardOtherVisitorsCard::class),
        );

        $this->domain(ChildCardRegistry::class);
    }
}
