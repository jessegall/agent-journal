<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use Domain\Chat\Http\Resolvers\ChatChoicesResolver;
use Domain\Chat\Tests\Support\OpensChatWindows;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ChatChoicesResolver::class)]
final class ChatChoicesResolverTest extends EngineTestCase
{
    use OpensChatWindows;

    public function test_it_lists_the_chats_to_open_and_those_whose_name_holds_the_words(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $viewer = $this->actor();
        $garden = $inboxes->create(label: 'Garden notes', members: [$viewer]);

        $inboxes->create(label: 'Mail four', members: [$viewer]);

        $listed = $this->tabValues('chatChoices')['props']['chatChoices'];
        $found = $this->tabValues('chatChoices', ['findChat' => 'garden'])['props']['chatChoices'];

        $this->assertSame(2, $listed['chatCount']);
        $this->assertSame([$garden->id], array_column($found['groups'][0]['items'], 'key'));
    }
}
