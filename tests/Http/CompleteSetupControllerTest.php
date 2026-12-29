<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Setups\Enums\SetupRunStatus;
use App\Http\Controllers\Setup\CompleteSetupController;
use Domain\TestExtension\TestExtensionDomain;
use Override;
use Tests\Engine\Extensions\SeedsExtensions;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;

#[TestSubject(CompleteSetupController::class)]
final class CompleteSetupControllerTest extends EngineTestCase
{
    use MigratesFixtures;
    use SeedsExtensions;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->migrateFixtures(new TestExtensionDomain()->migrations());
    }

    public function test_the_end_of_an_extensions_setup_goes_to_the_page_of_the_extension(): void
    {
        $this->actingOwner();

        $version = $this->keptVersion('test-extension');

        $this->installsList(['test-extension' => $version], domains: ['test-extension' => TestExtensionDomain::class]);

        $this->get(route('setups.done', 'test-extension'))
            ->assertRedirect(route('settings.extensions.show', $version->extensionId));

        $this->assertDatabaseHas('setup_runs', ['status' => SetupRunStatus::Completed->value]);
    }

    public function test_a_setup_of_the_journal_is_not_ended_this_way(): void
    {
        $this->actingOwner();
        $this->withExceptionHandling();

        $this->get('/setups/welcome/done')->assertNotFound();
        $this->assertDatabaseEmpty('setup_runs');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }
}
