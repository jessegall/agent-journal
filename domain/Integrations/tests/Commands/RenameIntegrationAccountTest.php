<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Records\Exceptions\RecordMissing;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Integrations\Commands\RenameIntegrationAccount\RenameIntegrationAccountCommand;
use Domain\Integrations\Data\RenameIntegrationAccountData;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RenameIntegrationAccountCommand::class)]
final class RenameIntegrationAccountTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsIntegrations;

    public function test_a_user_gives_an_account_another_name_and_an_agent_does_not(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $owner = $this->actor();
        $account = $this->connectedAccount($owner);

        $rename = static fn (): RenameIntegrationAccountCommand => new RenameIntegrationAccountCommand(
            $account->id,
            RenameIntegrationAccountData::new(' Build checker '),
        );

        $this->asActor($this->agentActor(), fn () => $this->assertThrows(
            fn () => $this->dispatch($rename()),
            RecordMissing::class,
        ));

        $this->asActor($owner, fn () => $this->dispatch($rename()));

        $this->assertSame('Build checker', IntegrationAccount::query()->findOrFail($account->id)->shortName());
    }
}
