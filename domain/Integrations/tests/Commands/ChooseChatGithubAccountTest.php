<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Commands\ChooseChatGithubAccount\ChooseChatGithubAccountCommand;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Models\ChatGithubAccount;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Auth\Access\AuthorizationException;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(ChooseChatGithubAccountCommand::class)]
final class ChooseChatGithubAccountTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_a_chat_has_one_github_account_the_one_chosen_last(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $owner = $this->actor();
        $first = $this->connectedAccount($owner);
        $second = $this->namedAccount($owner, 'Work', self::FAKE_TOKEN);
        $chatId = $this->domain(InboxesApi::class)->createFor($owner, 'Work', [$owner])->id;

        $this->dispatch(new ChooseChatGithubAccountCommand($first->id, $chatId));
        $this->dispatch(new ChooseChatGithubAccountCommand($second->id, $chatId));

        $this->assertSame([$second->id], ChatGithubAccount::query()->forChat($chatId)->pluck('account_id')->all());
    }

    public function test_nobody_gives_the_account_of_somebody_else_to_a_chat(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $account = $this->connectedAccount($this->actor());
        $member = $this->newActor();
        $chatId = $this->domain(InboxesApi::class)->createFor($member, 'Work', [$member])->id;

        $this->expectException(AuthorizationException::class);

        $this->asActor($member, fn () => $this->dispatch(new ChooseChatGithubAccountCommand($account->id, $chatId)));
    }

    public function test_a_member_does_not_choose_the_account_in_a_chat_of_somebody_else(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $member = $this->actor();
        $account = $this->connectedAccount($member);
        $owner = $this->newActor();
        $chatId = $this->domain(InboxesApi::class)->createFor($owner, 'Work', [$owner, $member])->id;

        $this->expectExceptionObject(IntegrationAccountRefused::notOwnChat());

        $this->asActor($member, fn () => $this->dispatch(new ChooseChatGithubAccountCommand($account->id, $chatId)));
    }
}
