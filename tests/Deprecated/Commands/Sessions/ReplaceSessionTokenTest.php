<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Sessions;

use App\Deprecated\Records\Exceptions\RecordUnavailable;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Sessions\Commands\OpenSession\OpenSessionCommand;
use App\Deprecated\Sessions\Commands\ReplaceSessionToken\ReplaceSessionTokenCommand;
use App\Deprecated\Sessions\Dtos\SessionOptions;
use App\Deprecated\Sessions\Models\SessionToken;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

#[TestsCommand(ReplaceSessionTokenCommand::class)]
final class ReplaceSessionTokenTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_it_issues_then_rotates_the_same_credential(): void
    {
        $this->journal->owner()->idleAgent('Writer');
        $account = $this->journal->createAccount('Start');
        $agentId = $this->journal->agentCalled('Writer')->id;
        $id = $this->journal->asSystem(
            new OpenSessionCommand(
                $agentId,
                new SessionOptions($account->driver, $account->id, 'haiku', 'low'),
            ),
        )->get()->id;
        $session = AgentSessionResolver::one($id)->resolve();
        $firstDigest = SessionToken::digestOf('first-token');
        $nextDigest = SessionToken::digestOf('next-token');

        $this->assertNull($session->sessionToken);
        $this->journal->asSystem(new ReplaceSessionTokenCommand($id, $firstDigest));
        $issued = $session->refresh()->sessionToken;
        $this->assertInstanceOf(SessionToken::class, $issued);
        $this->assertSame($firstDigest, $issued->token_hash);

        $this->journal->asSystem(new ReplaceSessionTokenCommand($id, $nextDigest));
        $current = $session->refresh()->sessionToken;
        $this->assertInstanceOf(SessionToken::class, $current);
        $this->assertSame($issued->id, $current->id);
        $this->assertSame($nextDigest, $current->token_hash);
    }

    public function test_it_refuses_a_missing_session(): void
    {
        $this->expectException(RecordUnavailable::class);

        $this->journal->asSystem(
            new ReplaceSessionTokenCommand(strtolower((string) Str::ulid()), SessionToken::digestOf('token')),
        );
    }
}
