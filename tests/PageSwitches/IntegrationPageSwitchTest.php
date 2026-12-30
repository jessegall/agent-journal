<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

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
    use MakesIntegrationPageRecords;
    use OpensSecondRecords;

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
}
