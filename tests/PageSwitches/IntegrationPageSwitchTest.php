<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use Domain\Integrations\Models\IntegrationChange;
use Domain\Integrations\Models\IntegrationProposal;
use Domain\Integrations\Tests\Support\SeedsChanges;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Domain\Integrations\Tests\Support\SeedsProposals;
use Override;
use Tests\PageActions\PressesPageActions;
use Tests\PageActions\UnpressedActionRegistry;
use Tests\Support\Attributes\WalkerTest;

/**
 * Every page of the integrations, opened from the others.
 */
#[WalkerTest]
final class IntegrationPageSwitchTest extends PageSwitchTestCase
{
    use PressesPageActions;
    use OpensSecondRecords;
    use SeedsChanges;
    use SeedsIntegrations;
    use SeedsProposals;

    private IntegrationChange $change;

    private IntegrationProposal $proposed;

    /**
     * The services of tunnels that were not opened yet.
     *
     * @var list<string>
     */
    private array $builtInServices = ['tunler', 'ngrok'];

    /**
     * The one account GitHub gives a user, once it is connected.
     */
    private string $githubAccountId = '';

    #[Override]
    protected static function opens(string $address): bool
    {
        return explode('/', $address)[0] === 'integrations';
    }

    #[Override]
    protected function openJournal(string $address): void
    {
        $this->change = $this->preparedChange();

        $this->propose()->assertHasNoErrors();

        $this->proposed = IntegrationProposal::query()->sole();

        // Each service has its own address book, and here the pages of both are read.
        $this->setUpSeedsIntegrations();

        $this->fakeGithub();

        // Only an owner sees the services that come with the journal.
        $this->makeOwner($this->owner);
    }

    /**
     * The made-up change names a connected account that is not there, so deleting it finds none.
     *
     * @return list<string>
     */
    protected function unpressed(): array
    {
        return [...UnpressedActionRegistry::ofNoPage(), 'DeleteIntegrationAccountCommand'];
    }

    /**
     * Only an account of GitHub has a list, and there is one of those.
     */
    #[Override]
    protected function canBeShown(string $address): bool
    {
        return ! str_contains($address, "{$this->account->id}/lists/");
    }

    #[Override]
    protected function recordAt(string $address, array $records): string
    {
        return match ($address) {
            'integrations/{integration}' => $this->accountOf(),
            'integrations/{integration}/lists/{tool}' => 'repositories',
            'integrations/built-in/{service}' => $this->builtInService(),
            'integrations/changes/{change}' => $this->change->id,
            'integrations/proposals/{proposal}' => $this->proposed->id,
        };
    }

    /**
     * The connected GitHub account, whose lists the pages show; the account of the other service once that one is given.
     */
    private function accountOf(): string
    {
        if ($this->githubAccountId !== '') {
            return $this->account->id;
        }

        return $this->githubAccountId = $this->connectedAccount($this->owner)->id;
    }

    /**
     * A service that comes with the journal; another one the second time.
     */
    private function builtInService(): string
    {
        return array_shift($this->builtInServices) ?? 'tunler';
    }
}
