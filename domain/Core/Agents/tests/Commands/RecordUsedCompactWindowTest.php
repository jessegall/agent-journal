<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use Domain\Core\Agents\Commands\RecordUsedCompactWindow\RecordUsedCompactWindowCommand;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RecordUsedCompactWindowCommand::class)]
final class RecordUsedCompactWindowTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_the_window_a_session_uses_is_kept_and_only_a_chosen_one_holds_for_the_next(): void
    {
        $this->actor();

        $agentId = $this->agentOn($this->codexAccount('Agents'))->id;
        $chosen = Agent::query()->findOrFail($agentId)->compact_window;

        $this->dispatch(new RecordUsedCompactWindowCommand($agentId, 300_000, isChosen: false));
        $this->assertWindows($agentId, $chosen, 300_000);

        $this->dispatch(new RecordUsedCompactWindowCommand($agentId, 500_000, isChosen: true));
        $this->assertWindows($agentId, 500_000, 500_000);
    }

    /**
     * Asserts the window the agent has for its next session and the one it uses now.
     */
    private function assertWindows(string $agentId, int $chosen, int $used): void
    {
        $agent = Agent::query()->findOrFail($agentId);

        $this->assertSame([$chosen, $used], [$agent->compact_window, $agent->used_compact_window->get()]);
    }
}
