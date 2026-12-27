<?php

declare(strict_types=1);

namespace Tests\Engine\Drivers;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Domains\Ids;
use App\Engine\Drivers\Accounts\AccountFilters;
use App\Engine\Drivers\Accounts\AccountsApi;
use App\Engine\Drivers\Accounts\Commands\CreateLocalAccount\CreateLocalAccountCommand;
use App\Engine\Drivers\Accounts\Commands\ShareAccount\ShareAccountCommand;
use App\Engine\Drivers\Accounts\Contracts;
use App\Engine\Drivers\Accounts\Data\CreateLocalAccountData;
use App\Engine\Options\Some;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AccountsApi::class)]
final class AccountsApiTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_a_user_finds_the_accounts_it_may_use_and_its_own_machine_apart(): void
    {
        $owner = $this->actor()->actorId();
        $claude = new ClaudeAccountProvider();
        $heldId = $this->heldAccount(new ClaudeAccountProvider(), 'Held');
        $localId = $this->createLocalAccount();
        $stranger = $this->newActor()->actorId();

        $this->dispatch(new ShareAccountCommand($heldId, isAllowed: false));

        $this->assertSame([$heldId], $this->idsOf(AccountFilters::readyFor($owner)));
        $this->assertSame([$heldId], $this->idsOf(AccountFilters::offeredTo($claude, $owner)));
        $this->assertSame([$localId], $this->idsOf(AccountFilters::localOf($owner, $claude)));
        $this->assertEqualsCanonicalizing([$heldId, $localId], $this->idsOf(AccountFilters::allowedFor($owner)));
        $this->assertEqualsCanonicalizing([$heldId, $localId], $this->idsOf(AccountFilters::usableBy($owner, $claude)));

        $this->assertSame([], $this->idsOf(AccountFilters::readyFor($stranger)));
        $this->assertSame([], $this->idsOf(AccountFilters::allowedFor($stranger)));
        $this->assertSame([], $this->idsOf(AccountFilters::offeredTo(new CodexAccountProvider(), $owner)));
    }

    public function test_an_agent_keeps_the_account_it_runs_on_among_those_it_is_offered(): void
    {
        $this->actor();

        $heldId = $this->heldAccount(new ClaudeAccountProvider(), 'Held');
        $stranger = $this->newActor()->actorId();

        $this->dispatch(new ShareAccountCommand($heldId, isAllowed: false));

        $kept = AccountFilters::offeredTo(new ClaudeAccountProvider(), $stranger, new Some($heldId));

        $this->assertSame([$heldId], $this->idsOf($kept));
    }

    public function test_an_account_says_where_its_login_is(): void
    {
        $this->actor();

        $accounts = $this->app->make(Contracts\AccountsApi::class);
        $heldId = $this->heldAccount(new ClaudeAccountProvider(), 'Held');

        $this->assertFalse($accounts->findOrFailById($heldId)->isLocal);
        $this->assertTrue($accounts->findOrFailById($this->createLocalAccount())->isLocal);
        $this->assertTrue($accounts->findById((string) Str::ulid())->isEmpty());
    }

    /**
     * A local Claude account of the actor, by its id.
     */
    private function createLocalAccount(): string
    {
        $data = CreateLocalAccountData::new(new ClaudeAccountProvider());

        return $this->dispatch(new CreateLocalAccountCommand((string) Str::ulid(), $data))->id;
    }

    /**
     * The ids of the accounts the filters leave.
     *
     * @param  AccountFilters  $filters
     * @return list<string>
     */
    private function idsOf(AccountFilters $filters): array
    {
        return $this->app->make(Contracts\AccountsApi::class)->findMany($filters, new Ids());
    }
}
