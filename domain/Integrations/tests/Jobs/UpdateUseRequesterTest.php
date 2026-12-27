<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Jobs;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Integrations\Enums\UpdateUse;
use Domain\Integrations\Jobs\UpdateUseRequester;
use Domain\Integrations\Resources\IntegrationAccountResource;
use Domain\Integrations\Support\ServiceSwitchReader;
use Domain\Integrations\Tests\Support\PlaysPrivateJournal;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateUseRequester::class)]
final class UpdateUseRequesterTest extends EngineTestCase
{
    use PlaysPrivateJournal;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([UpdateUseRequester::class]);
    }

    public function test_connecting_an_account_that_reads_the_private_repository_shows_its_owner_the_question(): void
    {
        $this->playJournalRepository(true, self::FAKE_TOKEN);

        $account = $this->connectedAccount($this->makeOwner($this->actor()));
        $other = $this->connectedAccount($this->newActor());

        Queue::assertPushed(UpdateUseRequester::class);

        $this->runJob();

        $this->assertUse(UpdateUse::Requested, $account);
        $this->assertUse(UpdateUse::NotRequested, $other);
    }

    public function test_an_account_that_does_not_read_it_gets_no_question(): void
    {
        $this->playJournalRepository();

        $account = $this->connectedAccount($this->makeOwner($this->actor()));

        $this->runJob();

        $this->assertUse(UpdateUse::NotRequested, $account);
    }

    public function test_a_public_repository_needs_no_choice_and_gets_no_key(): void
    {
        $this->playJournalRepository(false);

        $account = $this->connectedAccount($this->makeOwner($this->actor()));

        $this->runJob();

        $this->assertUse(UpdateUse::NotRequested, $account);
        $this->assertNoKeySent();
    }

    public function test_nothing_goes_to_github_while_it_is_off(): void
    {
        $this->playJournalRepository(true, self::FAKE_TOKEN);

        $account = $this->connectedAccount($this->makeOwner($this->actor()));

        $this->dispatch(new UpdateSettingCommand(ServiceSwitchReader::GITHUB, false));
        $this->runJob();

        $this->assertUse(UpdateUse::NotRequested, $account);
        $this->assertNoKeySent();
    }

    /**
     * Runs the job now.
     */
    private function runJob(): void
    {
        $this->app->make(Dispatcher::class)->dispatchNow(new UpdateUseRequester());
    }

    /**
     * Checks the choice on updates at the account.
     */
    private function assertUse(UpdateUse $expected, IntegrationAccountResource $account): void
    {
        $this->assertSame($expected, $this->stored($account)->update_use);
    }

    /**
     * Checks that no key went to the repository the journal comes from.
     */
    private function assertNoKeySent(): void
    {
        Http::assertNotSent(static fn (Request $sent): bool => str_ends_with($sent->url(), 'octo-test/journal')
            && $sent->hasHeader('Authorization'));
    }
}
