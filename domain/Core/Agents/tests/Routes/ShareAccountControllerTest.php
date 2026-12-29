<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Routes;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Actors\Commands\DeleteUser\DeleteUserCommand;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Commands\ShareAccount\ShareAccountCommand;
use App\Engine\Drivers\Accounts\Exceptions\AccountRefused;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Dto\AgentChoice;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Controllers\Accounts\ShareAccountController;
use App\Models\User;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\OnServer;
use Domain\Core\Agents\Support\AgentAccountAccess;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Turns\InboxTurnRunner;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShareAccountController::class)]
final class ShareAccountControllerTest extends EngineTestCase
{
    use SeedsAccounts;

    private User $ada;

    private User $grace;

    private string $accountId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->ada = User::ofActor($this->actor());
        $this->grace = $this->newActor();
        $this->accountId = $this->codexAccount('Work');

        $this->share(isAllowed: false);
    }

    public function test_its_owner_shares_the_account_with_one_user_with_everyone_or_with_nobody(): void
    {
        $this->assertFalse($this->mayUse($this->grace));
        $this->assertTrue($this->mayUse($this->ada));

        $this->share(isAllowed: true, user: new Some($this->grace));

        $this->assertTrue($this->mayUse($this->grace));
        $this->assertFalse($this->mayUse($this->newActor()));

        $this->share(isAllowed: false, user: new Some($this->grace));

        $this->assertFalse($this->mayUse($this->grace));

        $this->share(isAllowed: true);

        $this->assertTrue($this->mayUse($this->grace));
    }

    public function test_nobody_else_chooses_who_may_use_it(): void
    {
        $this->share(isAllowed: true, user: new Some($this->grace));

        $this->withExceptionHandling()->actingAs($this->grace)
            ->post($this->address(), ['isAllowed' => 1])
            ->assertNotFound();

        $this->assertFalse(Account::query()->findOrFail($this->accountId)->is_for_everyone);
    }

    public function test_a_user_starts_no_chat_on_an_account_that_is_not_for_them(): void
    {
        $this->expectException(AccountRefused::class);

        $this->startChatOf($this->grace);
    }

    public function test_an_agent_starts_others_on_what_its_owner_may_use_whoever_else_joins_its_chat(): void
    {
        $chat = $this->startChatOf($this->ada);
        $access = $this->app->make(AgentAccountAccess::class);
        $other = $this->codexAccount('Other');

        $this->dispatch(new ShareAccountCommand($other, isAllowed: false));

        $usable = fn (): array => $access->usableAccounts($chat->agentActorId, new CodexAccountProvider())
            ->get()->modelKeys();

        $this->assertEqualsCanonicalizing([$this->accountId, $other], $usable());

        $this->dispatch(new AddInboxMemberCommand($chat->inbox->id, $this->grace->id));

        $this->assertEqualsCanonicalizing([$this->accountId, $other], $usable());
    }

    public function test_a_turn_starts_only_while_someone_in_the_chat_may_use_the_account(): void
    {
        $this->share(isAllowed: true, user: new Some($this->grace));

        $chat = $this->startChatOf($this->grace);

        $this->share(isAllowed: false, user: new Some($this->grace));

        $this->expectException(AccountRefused::class);

        $this->app->make(InboxTurnRunner::class)->settingsOf($chat->agentActorId, $chat->inbox->id);
    }

    public function test_a_deleted_user_is_taken_off_the_accounts_shared_with_them(): void
    {
        $this->makeOwner($this->ada);

        $this->share(isAllowed: true, user: new Some($this->grace));

        $this->asActor($this->ada, fn () => $this->dispatch(new DeleteUserCommand($this->grace->id)));

        $this->assertSame([], Account::query()->findOrFail($this->accountId)->user_ids);
    }

    /**
     * @param  bool  $isAllowed
     * @param  Option<User>  $user
     * @return void
     */
    private function share(bool $isAllowed, Option $user = new None()): void
    {
        $values = ['isAllowed' => (int) $isAllowed];

        foreach ($user as $chosen) {
            $values['user'] = $chosen->id;
        }

        $this->actingAs($this->ada)->from('/accounts')->post($this->address(), $values)->assertRedirect('/accounts');
    }

    /**
     * @return string
     */
    private function address(): string
    {
        return ReaderActionAddress::of(ShareAccountCommand::class, $this->accountId);
    }

    /**
     * @param  User  $user
     * @return bool
     */
    private function mayUse(User $user): bool
    {
        $listed = Account::query()->held()->allowedFor($user->id)->whereKey($this->accountId)->exists();

        $this->assertSame($listed, Account::query()->findOrFail($this->accountId)->isAllowedFor($user->id));

        return $listed;
    }

    /**
     * @param  Actor  $user
     * @return object
     */
    private function startChatOf(Actor $user): object
    {
        return $this->asActor($user, fn () => $this->domain(AgentsApi::class)->start(
            new OnServer(),
            new AgentChoice(new CodexAccountProvider(), 'gpt-6-luna', 'low'),
            'Talk',
            new Some($this->accountId),
        )->conversation());
    }
}
