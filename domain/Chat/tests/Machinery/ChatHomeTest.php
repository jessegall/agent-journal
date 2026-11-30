<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Machinery;

use App\Models\Agents\MainAgentDesignation;
use Domain\Chat\Support\ChatHome;
use Domain\Chat\Tests\TestCase;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;

/**
 * Home opens the main agent's chat page; with no main agent yet it shows its own page.
 */
#[TestsMachinery(ChatHome::class)]
final class ChatHomeTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_home_opens_the_main_agents_chat(): void
    {
        $this->journal->owner()->installProfiles()->installMainAgent();
        $main = MainAgentDesignation::resolveDesignatedAgent();

        $this->actingAs($this->journal->ownerUser())
            ->get(route('home'))
            ->assertRedirect(route('chat.agent-chat', ['agent' => $main->id], false));
    }

    public function test_home_without_a_main_agent_opens_no_chat(): void
    {
        $this->journal->owner()->installProfiles();

        $this->actingAs($this->journal->ownerUser())->get(route('home'))->assertOk();
    }
}
