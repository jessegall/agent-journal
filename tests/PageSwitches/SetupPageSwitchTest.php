<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use App\Engine\Actors\Commands\ConfirmTwoStep\ConfirmTwoStepCommand;
use App\Engine\Actors\Commands\CreateFirstUser\CreateFirstUserCommand;
use App\Engine\Docker\Contracts\DockerService;
use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Resources\IntegrationAccountResource;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use LogicException;
use Override;
use Tests\Drivers\SeenDocker;
use Tests\PageActions\PressesPageActions;
use Tests\Support\Attributes\WalkerTest;

/**
 * Every step of a setup that someone signed in goes through, opened from the others.
 */
#[WalkerTest]
final class SetupPageSwitchTest extends PageSwitchTestCase
{
    use PressesPageActions;
    use SeedsIntegrations;

    #[Override]
    protected static function opens(string $address): bool
    {
        return str_starts_with($address, 'setup') && ! FirstAccountPageSwitchTest::opens($address);
    }

    #[Override]
    protected function openJournal(string $address): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $docker = $this->agentsDisk();

        // Bound and not given as one object, as each visit forgets what the visit before it made.
        $this->app->bind(DockerService::class, static fn (): SeenDocker => $docker);

        $user = $this->dispatch(new CreateFirstUserCommand('Ada', 'Lovelace', 'ada@example.com', 'secret-words'));

        $this->actingAs($user);

        $this->current()->actAs($user);

        if (in_array($address, ['setup/scan', 'setup/codes'], true)) {
            $this->post('/setup/security');
        }

        if ($address === 'setup/codes') {
            $this->dispatch(new ConfirmTwoStepCommand());
        }

        if ($address === 'setup/local') {
            $this->post('/setup/local', ['next' => '/setup/local']);
        }

        $account = $address === 'setup/github/command' ? $this->waitingAccount($user) : $this->connectedAccount($user);

        $this->withSession(['setup.github' => [
            'accountId' => $account->id,
            'importId' => $address === 'setup/github/connecting' ? $this->importOf($account) : null,
        ]]);
    }

    #[Override]
    protected static function queryOf(string $address): string
    {
        return str_starts_with($address, 'setup/github/repositories') ? '?repository='.self::READABLE_REPOSITORY : '';
    }

    #[Override]
    protected function canBeShown(string $address): bool
    {
        return $this->get($address)->isOk();
    }

    #[Override]
    protected function recordAt(string $address, array $records): string
    {
        throw new LogicException("No step of a setup has a record in its address: {$address}.");
    }

    /**
     * A repository the account copies, by the id of its import.
     */
    private function importOf(IntegrationAccountResource $account): string
    {
        return $this->dispatch(new CreateRepositoryImportCommand($account->id, $this->importData()))->id;
    }
}
