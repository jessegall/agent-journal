<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\DomainSwitches\Commands\UpdateDomainSwitch\UpdateDomainSwitchCommand;
use App\Engine\DomainSwitches\Data\UpdateDomainSwitchData;
use App\Engine\Domains\DomainRegistry;
use App\Models\User;
use Domain\Integrations\IntegrationsDomain;
use Domain\Integrations\Support\OwnerGithubKeyReader;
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

    public function test_the_key_is_there_while_integrations_is_off(): void
    {
        $this->connectOwner();

        $this->dispatch(new UpdateDomainSwitchCommand('integrations', UpdateDomainSwitchData::new(false)));
        $this->restartDomains();

        $this->assertFalse($this->app->make(DomainRegistry::class)->loads(IntegrationsDomain::class));
        $this->artisan('journal:github-key')->expectsOutput(self::FAKE_TOKEN)->assertSuccessful();
    }

    /**
     * Connects GitHub as an owner of the journal, with the fake token.
     */
    private function connectOwner(): void
    {
        $this->fakeGithub();
        $this->fakeSecrets();

        $owner = $this->actor();

        User::query()->whereKey($owner->actorId())->update(['is_owner' => true]);

        $this->connectedAccount($owner);
    }
}
