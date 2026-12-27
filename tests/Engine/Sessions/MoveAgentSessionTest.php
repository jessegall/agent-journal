<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Engine\Sessions\Commands\MoveAgentSession\MoveAgentSessionCommand;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\SeedsAgentSessions;

#[TestSubject(MoveAgentSessionCommand::class)]
final class MoveAgentSessionTest extends EngineTestCase
{
    use SeedsAgentSessions;

    public function test_the_session_goes_on_with_the_other_account(): void
    {
        $session = $this->sessionOf($this->actor());
        $accountId = $this->accountId();

        $this->assertNotSame($accountId, $session->account_id->get());

        $this->dispatch(new MoveAgentSessionCommand($session->id, $accountId));

        $this->assertSame($accountId, $session->refresh()->account_id->get());
    }
}
