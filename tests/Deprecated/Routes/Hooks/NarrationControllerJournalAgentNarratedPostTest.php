<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Hooks;

use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

#[TestsRoute('POST', 'hooks.journal.agent-narrated')]
final class NarrationControllerJournalAgentNarratedPostTest extends TestCase
{
    use RefreshHookDatabase;

    private const string ROUTE = 'hooks.journal.agent-narrated';

    public function test_narration_requires_a_session_token(): void
    {
        $this->journal->post(self::ROUTE, payload: ['text' => 'Reading.'])->assertUnauthorized();
    }

    public function test_empty_narration_is_refused_before_the_stack_walk(): void
    {
        $this->journal->owner()->agent('Writer');
        $start = $this->journal->startCalled('Writer');

        $this->journal->post(self::ROUTE, payload: [], headers: [
            'Authorization' => 'Bearer '.$start->token,
            'Accept' => 'application/json',
        ])->assertUnprocessable()->assertJsonValidationErrors('text');
    }
}
