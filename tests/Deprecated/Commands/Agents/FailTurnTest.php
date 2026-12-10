<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Agents;

use App\Agents\Commands\FailTurn\FailTurnCommand;
use App\Agents\Commands\StartTurn\StartTurnCommand;
use App\Agents\Exceptions\StartRefused;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Data\TurnFailure;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Enums\TurnFailureCategory;
use App\Sessions\Enums\TurnStatus;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The queue worker fails a reserved turn whose container could not start, keeping why, and frees the session for its
 * next turn; a request that was never reserved fails nothing.
 */
#[TestsCommand(FailTurnCommand::class)]
final class FailTurnTest extends TestCase
{
    private const string REFUSAL = 'no conversation found with session id';

    use RefreshHookDatabase;

    public function test_a_reserved_turn_fails_with_the_provider_s_refusal_and_frees_the_session(): void
    {
        $session = AgentResolver::one(
            $this->journal->owner()->createAgent('Main')->id,
        )->resolve()->liveSession ?? $this->fail('No session.');
        $request = TurnRequest::forSession($session, 'Go on.', []);
        $this->journal->asSystem(new StartTurnCommand($request), 'turn start');
        $refusal = StartRefused::providerSessionRefused(self::REFUSAL);

        $this->journal->asSystem(new FailTurnCommand($request->sessionId, $request->id, $refusal->failure()),
            'turn failure',
        );

        $turn = $session->turns()->findOrFail($request->id);
        $this->assertSame(
            [SessionTurnStatus::Failed, TurnFailureCategory::ProviderRefused, $refusal->getMessage()],
            [$turn->status, $turn->failure?->category, $turn->failure?->reason],
        );
        $this->assertSame(TurnStatus::Failed, $session->refresh()->turn_status);
        $this->assertNull(AgentSessionResolver::one($session->id)->resolve()->liveTurn);
    }

    public function test_a_request_never_reserved_fails_nothing(): void
    {
        $this->journal->owner()->createAgent('Main');

        $sessionId = $this->journal->sessionOf('Main')->id;
        $this->journal->asSystem(new FailTurnCommand(
            $sessionId,
            '01jnoturn000000000000000000',
            self::failure(),
        ),
            'turn failure',
        );

        $this->assertSame(TurnStatus::Idle, $this->journal->sessionOf('Main')->refresh()->turn_status);
    }

    private static function failure(): TurnFailure
    {
        return TurnFailure::of(TurnFailureCategory::StartRefused, self::REFUSAL);
    }
}
