<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Machinery;

use Domain\Chat\Support\ChatHome;
use Domain\Chat\Tests\TestCase;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;

/**
 * Home opens the chat home, with or without a chat yet.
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
}
