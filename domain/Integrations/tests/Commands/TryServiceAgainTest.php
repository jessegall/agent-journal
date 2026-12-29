<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Records\Exceptions\RecordMissing;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Integrations\Commands\TryServiceAgain\TryServiceAgainCommand;
use Domain\Integrations\Exceptions\ActionRefused;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Tests\Support\SeedsProposals;
use Illuminate\Support\Facades\Http;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TryServiceAgainCommand::class)]
final class TryServiceAgainTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsProposals;

    public function test_an_agent_does_not_try_it(): void
    {
        $this->startProposing();

        $account = $this->weatherAccount($this->user);

        Http::fake();

        $this->assertThrows(fn () => $this->tryAgain($account, $this->agentActor()), RecordMissing::class);

        Http::assertNothingSent();
    }

    public function test_one_without_an_action_that_only_reads_is_never_called(): void
    {
        $this->startProposing();

        $account = $this->weatherAccount($this->user);

        Http::fake();

        $this->assertThrows(fn () => $this->tryAgain($account, $this->user), ActionRefused::class);

        Http::assertNothingSent();
    }

    /**
     * Tries the service of the account again as the actor.
     */
    private function tryAgain(IntegrationAccount $account, Actor $actor): void
    {
        $this->asActor($actor, fn () => $this->dispatch(new TryServiceAgainCommand($this->serviceOf($account)->id)));
    }
}
