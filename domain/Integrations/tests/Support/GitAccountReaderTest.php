<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\ChangeInboxAccess\ChangeInboxAccessCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\InboxAccess;
use Domain\Integrations\Dto\ContainerCaller;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\GitAccountReader;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(GitAccountReader::class)]
final class GitAccountReaderTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsIntegrations;

    public function test_only_the_account_of_somebody_who_writes_in_the_chat_is_used(): void
    {
        $this->setUpSeedsIntegrations();
        $this->fakeSecrets();
        $this->fakeGithub();

        $writer = $this->actor();
        $written = $this->connectedAccount($writer);
        $reader = $this->actor();
        $this->connectedAccount($reader);

        $agent = $this->agentActor();
        $chat = $this->domain(InboxesApi::class)->createFor($writer, 'Talk', [$writer, $reader, $agent]);

        $this->asActor($writer, fn () => $this->dispatch(
            new ChangeInboxAccessCommand($chat->id, $reader->actorId(), InboxAccess::Read),
        ));

        $caller = new ContainerCaller($agent->actorId());
        $choice = $this->app->make(GitAccountReader::class)->accountsFor($caller, 'acme/shop');

        $this->assertSame(
            [$written->id],
            array_map(static fn (IntegrationAccount $account): string => $account->id, $choice->accounts),
        );

        $shared = $this->domain(InboxesApi::class)->createFor($writer, 'Shared', [$writer, $reader, $agent]);
        $reached = new ContainerCaller($agent->actorId(), [InboxSubject::of($chat->id), InboxSubject::of($shared->id)]);

        $this->assertSame([], $this->app->make(GitAccountReader::class)->accountsFor($reached, 'acme/shop')->accounts);
    }
}
