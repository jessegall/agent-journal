<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Machinery;

use Domain\Chat\Http\Controllers\ChatController;
use Domain\Chat\Support\NoAccountsYet;
use Domain\Chat\Tests\TestCase;
use Illuminate\Http\Response;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;

/**
 * An agent's chat page shows the No accounts yet state, with its action to the account wizard, while no account is
 * signed in, and shows none once one is.
 */
#[TestsMachinery(NoAccountsYet::class)]
final class NoAccountsYetTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_chat_shows_no_accounts_yet_with_the_wizard_while_no_account_is_signed_in(): void
    {
        $this->journal->owner()->idleAgent('Planner', 'main-agent');

        $this->chatOf('Planner')->assertInertia(fn (AssertableInertia $page) => $page->component(ChatController::PAGE)
            ->where('chat.noAccounts.children.1.text', NoAccountsYet::TITLE)
            ->where('chat.noAccounts.children.1.detail', NoAccountsYet::SENTENCE)
            ->where('chat.noAccounts.children.2.action.href', '/accounts?add=1')
            ->etc());
    }

    public function test_the_chat_shows_no_such_state_once_an_account_is_signed_in(): void
    {
        $this->journal->owner()->chooseActiveAccounts()->idleAgent('Planner', 'main-agent');

        $this->chatOf('Planner')->assertInertia(fn (AssertableInertia $page) => $page->component(ChatController::PAGE)
            ->missing('chat.noAccounts')
            ->etc());
    }

    /**
     * @return TestResponse<Response>
     */
    private function chatOf(string $agent): TestResponse
    {
        return $this->actingAs($this->journal->ownerUser())
            ->get(route('chat.agent-chat', ['agent' => $this->journal->agentCalled($agent)->id]));
    }
}
