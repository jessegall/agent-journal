<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Domains\DomainRegistry;
use App\Engine\DomainSwitches\Commands\UpdateDomainSwitch\UpdateDomainSwitchCommand;
use App\Engine\DomainSwitches\Data\UpdateDomainSwitchData;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Models\User;
use Domain\Integrations\Enums\UpdateUse;
use Domain\Integrations\IntegrationsDomain;
use Domain\Integrations\Support\OwnerGithubKeyReader;
use Domain\Integrations\Support\ServiceSwitchReader;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

/**
 * The key that updates and image builds take for private code.
 */
#[TestSubject(OwnerGithubKeyReader::class)]
final class OwnerGithubKeyReaderTest extends EngineTestCase
{
    use PlaysPrivateJournal;

    private const string SECOND_TOKEN = 'a-second-fake-token';

    public function test_the_command_prints_the_key_of_the_account_whose_owner_allowed_it(): void
    {
        $this->playJournalRepository(true, self::FAKE_TOKEN);

        $owner = $this->makeOwner($this->actor());
        $account = $this->connectedAccount($owner);

        $this->artisan('journal:github-key')->assertFailed();

        $this->chooseUpdateUse($owner, $account);

        $this->artisan('journal:github-key')->expectsOutput(self::FAKE_TOKEN)->assertSuccessful();

        $this->chooseUpdateUse($owner, $account, UpdateUse::Refused);

        $this->artisan('journal:github-key')->assertFailed();
    }

    public function test_of_two_owners_only_the_one_who_allowed_it_gives_a_key(): void
    {
        $this->playJournalRepository(true, self::FAKE_TOKEN, self::SECOND_TOKEN);

        $first = $this->makeOwner($this->actor());
        $refused = $this->connectedAccount($first);
        $second = $this->makeOwner($this->newActor());
        $allowed = $this->namedAccount($second, 'Journal', self::SECOND_TOKEN);

        $this->chooseUpdateUse($first, $refused, UpdateUse::Refused);
        $this->chooseUpdateUse($second, $allowed);

        $this->artisan('journal:github-key')->expectsOutput(self::SECOND_TOKEN)->assertSuccessful();
    }

    #[WritesRecords('a journal without an owner, which no command leaves')]
    public function test_the_key_of_a_user_who_owns_no_journal_any_more_is_never_given(): void
    {
        $this->allowedOwner();

        User::query()->update(['is_owner' => false]);

        $this->artisan('journal:github-key')->assertFailed();
    }

    public function test_an_account_that_no_longer_reads_the_repository_gives_no_key(): void
    {
        $this->allowedOwner('the-token-of-somebody-else');

        $this->artisan('journal:github-key')->assertFailed();
    }

    public function test_a_public_repository_needs_no_key_so_none_is_given(): void
    {
        $this->playJournalRepository(false);

        $owner = $this->makeOwner($this->actor());

        $this->chooseUpdateUse($owner, $this->connectedAccount($owner));

        $this->artisan('journal:github-key')->assertFailed();
    }

    public function test_no_key_is_given_while_github_is_off_for_the_whole_journal(): void
    {
        $this->allowedOwner();

        $this->dispatch(new UpdateSettingCommand(ServiceSwitchReader::GITHUB, false));

        $this->artisan('journal:github-key')->assertFailed();
    }

    public function test_the_key_is_there_while_integrations_is_off(): void
    {
        $this->allowedOwner();

        $this->dispatch(new UpdateDomainSwitchCommand('integrations', UpdateDomainSwitchData::new(false)));
        $this->restartDomains();

        $this->assertFalse($this->app->make(DomainRegistry::class)->runs(IntegrationsDomain::class));
        $this->artisan('journal:github-key')->expectsOutput(self::FAKE_TOKEN)->assertSuccessful();
    }

    /**
     * An owner of the journal who lets updates use their account, where the reader is the token that reads the repository
     * the journal comes from.
     */
    private function allowedOwner(string $reader = self::FAKE_TOKEN): void
    {
        $this->playJournalRepository(true, $reader);

        $owner = $this->makeOwner($this->actor());

        $this->chooseUpdateUse($owner, $this->connectedAccount($owner));
    }
}
