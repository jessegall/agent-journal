<?php

declare(strict_types=1);

namespace Tests\Deprecated\Hooks;

use App\Agents\Enums\ActivityType;
use App\Agents\Models\ActivityEntry;
use App\Deprecated\Http\Controllers\Hooks\NarrationController;
use App\Messages\Models\Message;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsHook;
use Tests\Deprecated\Support\Entries\JournalHook;
use Tests\Deprecated\TestCase;

#[TestsHook(NarrationController::PROTOCOL, JournalHook::AgentNarrated)]
final class AgentNarratedTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = ['activity_entries', 'agent_stacks', 'hook_calls', 'messages'];

    private const string ROUTE = 'hooks.journal.agent-narrated';

    public function test_a_terminal_session_can_report_text_through_the_hook(): void
    {
        $this->journal->owner()->agent('Writer');
        $start = $this->journal->startCalled('Writer');

        $this->journal->post(self::ROUTE, payload: ['text' => 'Checking the type.'], headers: [
            'Authorization' => 'Bearer '.$start->token,
        ])->assertOk()->assertJsonPath('exitCode', 0);

        $entry = ActivityEntry::query()->sole();
        $this->assertSame(ActivityType::Narrated, $entry->type);
        $this->assertSame($start->session->agent_id, $entry->actor_id);
        $this->assertSame(0, Message::query()->count());
    }
}
