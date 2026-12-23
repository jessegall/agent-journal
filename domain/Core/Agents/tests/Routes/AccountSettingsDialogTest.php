<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Routes;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Actors\Commands\DeleteUser\DeleteUserCommand;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Commands\ShareAccount\ShareAccountCommand;
use App\Engine\Drivers\Accounts\Exceptions\AccountRefused;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Controllers\Accounts\ShareAccountController;
use App\Http\Data\DialogReferenceData;
use App\Http\Requests\DialogRequest;
use App\Models\User;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Http\Dialogs\AccountSettingsDialog;
use Domain\Core\Agents\Support\AgentAccountAccess;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Turns\InboxTurnRunner;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(AccountSettingsDialog::class)]
#[Tests(ShareAccountController::class)]
final class AccountSettingsDialogTest extends EngineTestCase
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

        $this->share(isAllowed: true, user: $this->grace);

        $this->assertTrue($this->mayUse($this->grace));
        $this->assertFalse($this->mayUse($this->newActor()));

        $this->share(isAllowed: false, user: $this->grace);

        $this->assertFalse($this->mayUse($this->grace));

        $this->share(isAllowed: true);

        $this->assertTrue($this->mayUse($this->grace));
    }

    public function test_the_choices_of_the_dialog_share_the_account(): void
    {
        $dialog = $this->dialog();

        $this->assertFalse($dialog['isForEveryone']);
        $this->assertSame([false, true], array_column($dialog['users'][0]['choices'], 'isCurrent'));

        $this->post($dialog['users'][0]['choices'][0]['action']['href']);

        $this->assertTrue($this->mayUse($this->grace));
        $this->assertSame([true, false], array_column($this->dialog()['users'][0]['choices'], 'isCurrent'));

        $this->post($dialog['everyone']['choices'][0]['action']['href']);

        $this->assertTrue($this->dialog()['isForEveryone']);
    }

    public function test_only_its_owner_opens_the_dialog(): void
    {
        $this->share(isAllowed: true, user: $this->grace);

        $this->withExceptionHandling()->actingAs($this->grace)->get('/accounts', [
            DialogRequest::DIALOG => $this->dialogReference()->key,
            DialogRequest::RECORD => $this->accountId,
        ])->assertNotFound();
    }

    public function test_nobody_else_chooses_who_may_use_it(): void
    {
        $this->share(isAllowed: true, user: $this->grace);

        $this->withExceptionHandling()->actingAs($this->grace)
            ->post($this->address(), ['isAllowed' => 1])
            ->assertNotFound();

        $this->assertFalse(Account::query()->findOrFail($this->accountId)->is_for_everyone);
    }

    public function test_a_user_sees_no_account_that_is_not_for_them(): void
    {
        $this->assertCount(1, $this->cardsOf($this->ada));
        $this->assertCount(0, $this->cardsOf($this->grace));

        $this->withExceptionHandling()->get(route('accounts.show', $this->accountId))->assertNotFound();

        $this->share(isAllowed: true, user: $this->grace);

        $shared = $this->cardsOf($this->grace);

        $this->assertCount(1, $shared);
        $this->assertNull($shared[0]['settings']);
        $this->assertNull($shared[0]['contextMenu']);
        $this->assertNotNull($this->cardsOf($this->ada)[0]['settings']);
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
        $this->share(isAllowed: true, user: $this->grace);

        $chat = $this->startChatOf($this->grace);

        $this->share(isAllowed: false, user: $this->grace);

        $this->expectException(AccountRefused::class);

        $this->app->make(InboxTurnRunner::class)->settingsOf($chat->agentActorId, $chat->inbox->id);
    }

    public function test_a_deleted_user_is_taken_off_the_accounts_shared_with_them(): void
    {
        $this->ada->is_owner = true;
        $this->ada->save();

        $this->share(isAllowed: true, user: $this->grace);

        $this->asActor($this->ada, fn () => $this->dispatch(new DeleteUserCommand($this->grace->id)));

        $this->assertSame([], Account::query()->findOrFail($this->accountId)->user_ids);
    }

    /**
     * @param  bool  $isAllowed
     * @param  User|null  $user
     * @return void
     */
    private function share(bool $isAllowed, User|null $user = null): void
    {
        $values = ['isAllowed' => (int) $isAllowed, ...($user === null ? [] : ['user' => $user->id])];

        $this->actingAs($this->ada)->from('/accounts')->post($this->address(), $values)->assertRedirect('/accounts');
    }

    /**
     * @return DialogReferenceData
     */
    private function dialogReference(): DialogReferenceData
    {
        return DialogReferenceData::forRecord(AccountSettingsDialog::class, $this->accountId);
    }

    /**
     * What the dialog shows its owner.
     *
     * @return array<string, mixed>
     */
    private function dialog(): array
    {
        $content = [];

        $this->assertDialog('/accounts', $this->dialogReference(), static function (AssertableInertia $page) use (&$content): void {
            $content = $page->toArray()['props']['dialog'];
        });

        return $content;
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
     * @param  User  $user
     * @return list<array<string, mixed>>
     */
    private function cardsOf(User $user): array
    {
        $this->actingAs($user);
        $this->current()->actAs($user);

        return $this->get(route('accounts.index'))->assertOk()->viewData('page')['props']['accounts'];
    }

    /**
     * @param  Actor  $user
     * @return object
     */
    private function startChatOf(Actor $user): object
    {
        return $this->asActor($user, fn () => $this->domain(AgentsApi::class)->startConversation(
            $this->accountId,
            label: 'Talk',
            driver: new CodexAccountProvider()->agentDriver(),
            model: 'gpt-6-luna',
            effort: 'low',
        ));
    }
}
