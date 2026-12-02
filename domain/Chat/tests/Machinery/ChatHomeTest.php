<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Machinery;

use Domain\Chat\Support\ChatHome;
use Domain\Chat\Tests\TestCase;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;

/**
 * Home opens the chat home, with or without a chat yet, and the chat home marks Home in the sidebar.
 */
#[TestsMachinery(ChatHome::class)]
final class ChatHomeTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_home_opens_the_chat_home(): void
    {
        $this->journal->owner()->installProfiles();

        $this->actingAs($this->journal->ownerUser())
            ->get(route('home'))
            ->assertRedirect(route('chat.home', [], false));
    }

    public function test_the_chat_home_marks_home_in_the_sidebar(): void
    {
        $this->journal->owner()->installProfiles();

        $this->actingAs($this->journal->ownerUser())->get(route('chat.home'))->assertInertia(
            function (AssertableInertia $page): void {
                $navigation = $page->toArray()['props']['navigation'];
                $isHome = fn (array $item) => ($item['url'] ?? null) === '/';
                $home = array_values(array_filter($navigation['items'], $isHome));

                $this->assertSame([$home[0]['key']], $navigation['current']);
            },
        );
    }
}
