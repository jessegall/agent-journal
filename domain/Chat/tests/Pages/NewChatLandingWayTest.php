<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use Domain\Chat\Http\Ways\NewChatLandingWay;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NewChatLandingWay::class)]
final class NewChatLandingWayTest extends EngineTestCase
{
    public function test_the_agents_page_offers_a_new_chat_beside_the_cards_of_agents(): void
    {
        $this->actor();

        $this->get('/agents')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('landing.ways', 2)
            ->where('landing.ways.1.action.href', route('chats.new'))
            ->where('landing.ways.1.title', __('chat.actions.label')));
    }
}
