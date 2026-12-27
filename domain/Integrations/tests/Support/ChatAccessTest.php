<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Commands\SetChatAccount\SetChatAccountCommand;
use Domain\Integrations\Data\SetChatAccountData;
use Domain\Integrations\Dto\ContainerCaller;
use Domain\Integrations\Dto\KeyPermit;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ChatAccess;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatAccess::class)]
final class ChatAccessTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsIntegrations;

    public function test_a_turn_gets_a_permit_until_a_chat_that_does_not_allow_the_account_reaches_it(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $user = $this->actor();
        $agent = $this->agentActor();
        $inboxes = $this->domain(InboxesApi::class);
        $work = $inboxes->createFor($user, 'Work', [$user, $agent]);
        $shared = $inboxes->createFor($user, 'Shared', [$user, $this->newActor(), $agent]);
        $account = IntegrationAccount::query()->findOrFail($this->connectedAccount($user)->id);

        $this->dispatch(new SetChatAccountCommand($account->id, SetChatAccountData::new($work->id, ChatAccountAccess::All)));

        foreach ($this->permitsOf($agent, $account, [$work->id]) as $permit) {
            $this->assertSame($account->id, $permit()->accountId);
        }

        foreach ($this->permitsOf($agent, $account, [$work->id, $shared->id]) as $permit) {
            $this->assertThrows($permit, IntegrationAccountRefused::class);
        }
    }

    /**
     * Each way to ask for the key of the account in a turn that counts for the chats.
     *
     * @param  Actor  $agent
     * @param  IntegrationAccount  $account
     * @param  list<string>  $chatIds
     * @return list<callable(): KeyPermit>
     */
    private function permitsOf(Actor $agent, IntegrationAccount $account, array $chatIds): array
    {
        $access = $this->app->make(ChatAccess::class);
        $caller = new ContainerCaller($agent->actorId(), array_map(InboxSubject::of(...), $chatIds));
        $address = RepositoryAddress::typed('octo-test/hello')->get();

        return [
            static fn (): KeyPermit => $access->permitForGithub($caller, $account->id),
            static fn (): KeyPermit => $access->permitForRepository($caller, $address, $account->id),
        ];
    }
}
