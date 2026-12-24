<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Records\Exceptions\RecordMissing;
use Domain\Integrations\Commands\RenameIntegrationAccount\RenameIntegrationAccountCommand;
use Domain\Integrations\Data\RenameIntegrationAccountData;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(RenameIntegrationAccountCommand::class)]
final class RenameIntegrationAccountTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_only_its_user_gives_an_account_another_name(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $owner = $this->actor();
        $account = $this->connectedAccount($owner);

        $rename = static fn (): RenameIntegrationAccountCommand => new RenameIntegrationAccountCommand(
            $account->id,
            RenameIntegrationAccountData::new(' Build checker '),
        );

        $this->asActor($this->newActor(), fn () => $this->assertThrows(
            fn () => $this->dispatch($rename()),
            RecordMissing::class,
        ));

        $this->asActor($owner, fn () => $this->dispatch($rename()));

        $this->assertSame('Build checker', IntegrationAccount::query()->findOrFail($account->id)->shortName());
    }
}
