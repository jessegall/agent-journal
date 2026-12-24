<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Domains\DomainRegistry;
use App\Engine\DomainSwitches\Commands\UpdateDomainSwitch\UpdateDomainSwitchCommand;
use App\Engine\DomainSwitches\Data\UpdateDomainSwitchData;
use App\Models\User;
use Domain\Integrations\IntegrationsDomain;
use Domain\Integrations\Support\OwnerGithubKeyReader;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

/**
 * The key that updates and image builds take for private code.
 */
#[Tests(OwnerGithubKeyReader::class)]
final class OwnerGithubKeyReaderTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_the_command_prints_the_key_of_the_account_an_owner_connected(): void
    {
        $this->artisan('journal:github-key')->assertFailed();

        $this->connectOwner();

        $this->artisan('journal:github-key')->expectsOutput(self::FAKE_TOKEN)->assertSuccessful();
    }

    public function test_the_key_of_a_user_who_owns_no_journal_is_never_given(): void
    {
        $this->connectOwner();

        User::query()->update(['is_owner' => false]);

        $this->artisan('journal:github-key')->assertFailed();
    }

    public function test_of_several_accounts_it_takes_the_one_that_reads_the_journals_repository(): void
    {
        $this->connectOwner(reader: 'a-second-fake-token');
        $this->namedAccount($this->current()->actor(), 'Journal', 'a-second-fake-token');

        $this->artisan('journal:github-key')->expectsOutput('a-second-fake-token')->assertSuccessful();
    }

    public function test_without_an_account_that_reads_a_private_repository_no_key_is_given(): void
    {
        $this->connectOwner(reader: 'the-token-of-somebody-else');

        $this->artisan('journal:github-key')->assertFailed();
    }

    public function test_a_public_repository_needs_no_key_so_none_is_given(): void
    {
        $this->connectOwner(isPrivate: false);

        $this->artisan('journal:github-key')->assertFailed();
    }

    public function test_the_key_is_there_while_integrations_is_off(): void
    {
        $this->connectOwner();

        $this->dispatch(new UpdateDomainSwitchCommand('integrations', UpdateDomainSwitchData::new(false)));
        $this->restartDomains();

        $this->assertFalse($this->app->make(DomainRegistry::class)->runs(IntegrationsDomain::class));
        $this->artisan('journal:github-key')->expectsOutput(self::FAKE_TOKEN)->assertSuccessful();
    }

    /**
     * Connects GitHub as an owner of the journal, with the fake token; the reader is the token that reads the repository
     * the journal comes from.
     */
    private function connectOwner(string $reader = self::FAKE_TOKEN, bool $isPrivate = true): void
    {
        config(['journal.release.repository' => 'https://github.com/octo-test/journal']);

        Http::fake(['api.github.com/repos/octo-test/journal' => static fn (Request $request) => Http::response(
            ['private' => $isPrivate],
            $request->hasHeader('Authorization', "Bearer {$reader}") ? 200 : 404,
        )]);

        $this->fakeGithub();
        $this->fakeSecrets();

        $owner = $this->actor();

        User::query()->whereKey($owner->actorId())->update(['is_owner' => true]);

        $this->connectedAccount($owner);
    }
}
