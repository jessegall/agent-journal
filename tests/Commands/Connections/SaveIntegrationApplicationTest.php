<?php

declare(strict_types=1);

namespace Tests\Commands\Connections;

use App\Connections\Integrations\Commands\SaveIntegrationApplication\SaveIntegrationApplicationCommand;
use App\Connections\Integrations\Commands\StartIntegration\StartIntegrationCommand;
use App\Connections\Integrations\IntegrationSecrets;
use App\Models\Connections\IntegrationApplication;
use Tests\Support\Connections\ArrangesOwnersConnects;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The owner saves the client of an application registered at the provider, its secret sealed.
 */
#[TestsCommand(SaveIntegrationApplicationCommand::class)]
final class SaveIntegrationApplicationTest extends TestCase
{
    use ArrangesOwnersConnects;
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->arrangeConnects();
    }

    protected function tearDown(): void
    {
        $this->forgetConnects();

        parent::tearDown();
    }

    public function test_the_saved_client_registers_the_application(): void
    {
        $this->journal->asOwner(new StartIntegrationCommand('gitlab', 'https://gitlab.com', '01jrequest0000000000000001'));
        $application = IntegrationApplication::query()->sole();
        $this->app->make(IntegrationSecrets::class)->stageValue('client-secret-2', $application->id, 'secret');

        $this->journal->asOwner(new SaveIntegrationApplicationCommand($application->id, 'client-2', 'client-secret-2'));

        $this->assertTrue($application->fresh()?->isRegistered());
    }
}
