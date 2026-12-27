<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Routes;

use App\Engine\Drivers\Accounts\Commands\ShareAccount\ShareAccountCommand;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Actions\ReaderActionAddress;
use App\Models\User;
use Domain\Core\Agents\Http\Resolvers\AccountSharingReader;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AccountSharingReader::class)]
final class AccountSharingReaderTest extends EngineTestCase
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

    public function test_the_choices_on_the_card_share_the_account(): void
    {
        $sharing = $this->sharing();

        $this->assertFalse($sharing['isForEveryone']);
        $this->assertSame([false, true], array_column($sharing['users'][0]['choices'], 'isCurrent'));

        $this->post($sharing['users'][0]['choices'][0]['action']['href']);

        $this->assertTrue($this->mayUse($this->grace));
        $this->assertSame([true, false], array_column($this->sharing()['users'][0]['choices'], 'isCurrent'));

        $action = $sharing['everyone']['choices'][0]['action'];
        $this->assertSame(['accounts'], $action['only']);
        $this->post($action['href']);

        $this->assertTrue($this->sharing()['isForEveryone']);
    }

    public function test_a_user_sees_no_account_that_is_not_for_them(): void
    {
        $this->assertCount(1, $this->cardsOf($this->ada));
        $this->assertCount(0, $this->cardsOf($this->grace));

        $this->withExceptionHandling()->get(route('accounts.show', $this->accountId))->assertNotFound();

        $this->share(isAllowed: true, user: new Some($this->grace));

        $shared = $this->cardsOf($this->grace);

        $this->assertCount(1, $shared);
        $this->assertNull($shared[0]['sharing']);
        $this->assertNull($shared[0]['renameUrl']);
        $this->assertNull($shared[0]['contextMenu']);
        $this->assertNotNull($this->cardsOf($this->ada)[0]['sharing']);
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
     * The sharing choices in the owner's account card.
     *
     * @return array<string, mixed>
     */
    private function sharing(): array
    {
        return $this->cardsOf($this->ada)[0]['sharing'];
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
}
