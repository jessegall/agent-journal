<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Commands\RenewIntegrationAccount\RenewIntegrationAccountCommand;
use Domain\Integrations\Data\RenewIntegrationAccountData;
use Domain\Integrations\Enums\IntegrationReadiness;
use Domain\Integrations\Events\IntegrationAccountRenewed;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resources\IntegrationAccountResource;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Facades\Http;

#[CommandTest(RenewIntegrationAccountCommand::class)]
final class RenewIntegrationAccountTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_git_works_before_consent_and_a_fresh_token_of_the_same_account_approves_its_reads(): void
    {
        $secrets = $this->fakeSecrets();

        $this->fakeGithub();

        $connected = $this->connectedAccount($this->actor());
        $before = $this->accountOf($connected);

        $this->assertSame(IntegrationReadiness::ApprovalNeeded, $before->readiness());
        $this->assertTrue($before->canClone());

        $this->recordEvents();

        $this->dispatch(new RenewIntegrationAccountCommand($connected->id, $this->approvalOf($before)));

        $account = $this->accountOf($connected);

        $this->assertSame(IntegrationReadiness::Ready, $account->readiness());
        $this->assertNotSame($before->secret_reference->get(), $account->secret_reference->get());
        $this->assertSame(1, $secrets->count());
        $this->assertRaised(IntegrationAccountRenewed::class);
    }

    public function test_a_token_of_another_account_is_refused_and_sealed_nowhere(): void
    {
        $secrets = $this->fakeSecrets();

        $owner = Http::response([
            'id' => 4242,
            'login' => self::FAKE_LOGIN,
        ]);

        $someoneElse = Http::response([
            'id' => 9999,
            'login' => 'someone-else',
        ]);

        Http::fake(['api.github.com/user' => Http::sequence([$owner, $someoneElse])]);

        $connected = $this->connectedAccount($this->actor());
        $data = $this->approvalOf($this->accountOf($connected));

        $refusal = $this->assertRefused(new RenewIntegrationAccountCommand($connected->id, $data));

        $this->assertSame('integration.other_identity', $refusal->refusal);
        $this->assertSame(1, $secrets->count());
        $this->assertSame(IntegrationReadiness::ApprovalNeeded, $this->accountOf($connected)->readiness());
    }

    public function test_an_approval_of_other_reads_than_the_file_declares_is_refused_before_the_service_is_asked(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $connected = $this->connectedAccount($this->actor());

        $data = RenewIntegrationAccountData::from([
            'token' => 'fake-token-for-tests',
            'approval' => str_repeat('a', 64),
            'previous' => IntegrationAccount::NO_READS,
        ]);

        Http::fake();

        $refusal = $this->assertRefused(new RenewIntegrationAccountCommand($connected->id, $data));

        $this->assertSame('integration.approval_changed', $refusal->refusal);
        Http::assertNothingSent();
    }

    /**
     * The account the resource stands for, read again.
     */
    private function accountOf(IntegrationAccountResource $account): IntegrationAccount
    {
        return IntegrationAccount::query()->findOrFail($account->id);
    }

    /**
     * The approval the account's page signs, with the fake token.
     */
    private function approvalOf(IntegrationAccount $account): RenewIntegrationAccountData
    {
        return RenewIntegrationAccountData::from([
            'token' => 'fake-token-for-tests',
            'approval' => $account->service()->readsHash(),
            'previous' => IntegrationAccount::NO_READS,
        ]);
    }

    /**
     * The refusal the command throws.
     */
    private function assertRefused(RenewIntegrationAccountCommand $command): IntegrationAccountRefused
    {
        try {
            $this->dispatch($command);
        } catch (IntegrationAccountRefused $refusal) {
            return $refusal;
        }

        $this->fail('The command was not refused.');
    }
}
