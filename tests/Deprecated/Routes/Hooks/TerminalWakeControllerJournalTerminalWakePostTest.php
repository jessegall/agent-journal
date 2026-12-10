<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Hooks;

use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

#[TestsRoute('POST', 'hooks.journal.terminal-wake')]
final class TerminalWakeControllerJournalTerminalWakePostTest extends TestCase
{
    use RefreshHookDatabase;

    private const string ROUTE = 'hooks.journal.terminal-wake';

    public function test_a_wake_requires_a_session_token(): void
    {
        $this->journal->post(self::ROUTE)->assertUnauthorized();
    }

    public function test_a_session_without_a_terminal_gets_no_work_at_once(): void
    {
        $this->journal->owner()->agent('Writer');
        $start = $this->journal->startCalled('Writer');

        $this->journal->post(self::ROUTE, headers: ['Authorization' => 'Bearer '.$start->token])->assertNoContent();
    }
}
