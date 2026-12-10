<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Events\LiveValueInvalidated;
use App\Deprecated\Http\UserChannel;
use Domain\Integrations\Commands\HandOverGithubLogin\HandOverGithubLoginCommand;
use Domain\Integrations\Commands\IssueGithubHandover\IssueGithubHandoverCommand;
use Domain\Integrations\Enums\CredentialSource;
use Domain\Integrations\Enums\GithubHandoverStatus;
use Domain\Integrations\Exceptions\GithubHandoverRefused;
use Domain\Integrations\Models\GithubHandover;
use Domain\Integrations\Tests\Fixtures\IntegrationFixtureBuilder;
use Domain\Integrations\Tests\TestCase;
use Illuminate\Support\Facades\Event;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;

#[TestsCommand(HandOverGithubLoginCommand::class)]
final class HandOverGithubLoginTest extends TestCase
{
    use RefreshHookDatabase;

    private IntegrationFixtureBuilder $integrations;

    protected function setUp(): void
    {
        parent::setUp();

        $this->integrations = $this->journal->owner()->fixtures(IntegrationFixtureBuilder::class);
    }

    public function test_the_waiting_handover_connects_its_owners_account_and_spends_its_code(): void
    {
        $handoverId = $this->journal->asOwner(new IssueGithubHandoverCommand('digest-1'))->get()->id;

        $this->handOver('digest-1');

        $handover = GithubHandover::query()->acrossActors()->whereKey($handoverId)->sole();
        $this->assertSame([GithubHandoverStatus::HandedOver, null], [$handover->status, $handover->code_digest]);
        $account = $this->integrations->githubAccountOf('Owner');
        $this->assertSame(['octo-owner', CredentialSource::CliHandover], [$account->login, $account->source]);
    }

    public function test_the_connection_refreshes_the_owners_integrations_and_account_choices(): void
    {
        $this->journal->asOwner(new IssueGithubHandoverCommand('digest-1'));
        Event::fake([LiveValueInvalidated::class]);

        $this->handOver('digest-1');

        $ownerChannel = 'private-'.UserChannel::nameFor($this->journal->ownerUser()->id);

        foreach ([PageData::Integrations, PageData::Accounts, PageData::Projects] as $list) {
            Event::assertDispatched(
                LiveValueInvalidated::class,
                fn (LiveValueInvalidated $change) => $change->broadcastAs() === $list->eventName()
                    && $change->broadcastOn()[0]->name === $ownerChannel,
            );
        }
    }

    public function test_a_spent_code_is_refused(): void
    {
        $this->journal->asOwner(new IssueGithubHandoverCommand('digest-1'));
        $this->handOver('digest-1');

        $this->expectExceptionObject(GithubHandoverRefused::codeUnknown());

        $this->handOver('digest-1');
    }

    public function test_an_expired_code_is_refused(): void
    {
        $handoverId = $this->journal->asOwner(new IssueGithubHandoverCommand('digest-1'))->get()->id;
        $handover = GithubHandover::query()->acrossActors()->whereKey($handoverId)->sole();
        $this->journal->travelTo($handover->expires_at->addMinute());

        $this->expectExceptionObject(GithubHandoverRefused::codeUnknown());

        $this->handOver('digest-1');
    }

    private function handOver(string $digest): void
    {
        $credential = $this->integrations->sealed('Owner', 'octo-owner', '4242424', CredentialSource::CliHandover);
        $command = new HandOverGithubLoginCommand(codeDigest: $digest, credential: $credential);
        $this->journal->asSystem($command, 'github handover');
    }
}
