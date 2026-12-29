<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Integrations\Commands\RequestUpdateUse\RequestUpdateUseCommand;
use Domain\Integrations\Commands\SetUpdateUse\SetUpdateUseCommand;
use Domain\Integrations\Data\SetUpdateUseData;
use Domain\Integrations\Enums\UpdateUse;
use Domain\Integrations\Events\UpdateUseChosen;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Resources\IntegrationAccountResource;
use Domain\Integrations\Tests\Support\PlaysPrivateJournal;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Throwable;

#[TestSubject(SetUpdateUseCommand::class)]
final class SetUpdateUseTest extends EngineTestCase
{
    use PlaysPrivateJournal;
    use SeedsAccounts;

    private Actor $owner;

    private IntegrationAccountResource $account;

    protected function setUp(): void
    {
        parent::setUp();

        $this->playJournalRepository();

        $this->owner = $this->makeOwner($this->actor());
        $this->account = $this->connectedAccount($this->owner);
    }

    public function test_an_owner_chooses_and_changes_it_later(): void
    {
        $this->dispatch(new RequestUpdateUseCommand($this->account->id));
        $this->recordEvents();

        $this->choose($this->owner, UpdateUse::Allowed);

        $this->assertSame(UpdateUse::Allowed, $this->stored($this->account)->update_use);
        $this->assertRaised(UpdateUseChosen::class);

        $this->choose($this->owner, UpdateUse::Refused);

        $this->assertSame(UpdateUse::Refused, $this->stored($this->account)->update_use);
    }

    public function test_an_account_without_a_request_takes_no_choice(): void
    {
        $this->assertRefused($this->owner, IntegrationAccountRefused::class);

        $this->assertSame(UpdateUse::NotRequested, $this->stored($this->account)->update_use);
    }

    public function test_neither_an_agent_nor_a_user_who_owns_no_journal_chooses(): void
    {
        $this->dispatch(new RequestUpdateUseCommand($this->account->id));

        $this->assertRefused($this->agentActor(), IntegrationAccountRefused::class);

        $user = $this->newActor();
        $usersAccount = $this->asActor($user, fn () => $this->connectedAccount($user));

        $this->dispatch(new RequestUpdateUseCommand($usersAccount->id));

        $this->account = $usersAccount;

        $this->assertRefused($user, IntegrationAccountRefused::class);
        $this->assertSame(UpdateUse::Requested, $this->stored($usersAccount)->update_use);
    }

    /**
     * Has the user choose whether updates may use the account.
     */
    private function choose(Actor $user, UpdateUse $use): void
    {
        $command = new SetUpdateUseCommand($this->account->id, SetUpdateUseData::new($use));

        $this->asActor($user, fn () => $this->dispatch($command));
    }

    /**
     * Checks that the user may not allow it.
     *
     * @param  Actor  $user
     * @param  class-string<Throwable>  $refusal
     */
    private function assertRefused(Actor $user, string $refusal): void
    {
        $this->assertThrows(fn () => $this->choose($user, UpdateUse::Allowed), $refusal);
    }
}
