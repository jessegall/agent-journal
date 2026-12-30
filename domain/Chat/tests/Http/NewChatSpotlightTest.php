<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Http;

use Domain\Chat\Http\Extensions\NewChatSpotlight;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NewChatSpotlight::class)]
final class NewChatSpotlightTest extends EngineTestCase
{
    public function test_the_spotlight_offers_it_under_its_name(): void
    {
        $this->actor();

        [$line] = $this->app->make(NewChatSpotlight::class)->items();

        $this->assertSame(__('chat.actions.label'), $line->item->label);
        $this->assertSame('chat.new-chat', $line->item->action->get()->type);
        $this->assertTrue($line->takesWords);
        $this->assertSame(route('chats.new', absolute: false), $line->item->action->get()->href);
    }
}
