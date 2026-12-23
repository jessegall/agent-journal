<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Screens\ChildCardRegistry;
use App\Http\Screens\ChildScreenRegistry;
use App\Http\Screens\Exceptions\ChildScreenRefused;
use Inertia\OptionalProp;
use Tests\Fixtures\Screens\BoardCard;
use Tests\Fixtures\Screens\BoardNotesScreen;
use Tests\Fixtures\Screens\BoardOtherVisitorsCard;
use Tests\Fixtures\Screens\BoardPage;
use Tests\Fixtures\Screens\BoardVisitorsCard;
use Tests\Fixtures\Screens\CardBoardsDomain;
use Tests\Fixtures\Screens\TwinCardBoardsDomain;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ChildCardRegistry::class)]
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

    public function test_what_a_card_holds_is_read_only_when_it_is_asked_for(): void
    {
        $this->runDomain(CardBoardsDomain::class);

        $contents = $this->domain(ChildCardRegistry::class)->contentsOf(BoardCard::class);

        $this->assertContainsOnlyInstancesOf(OptionalProp::class, $contents);
        $this->assertInstanceOf(BoardVisitorsCard::class, $contents['visitors']());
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
