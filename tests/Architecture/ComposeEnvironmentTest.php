<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\ComposeEnvironmentValidator;

/**
 * Every service that runs the application image gets the journal's one shared environment, so a step the queue or the
 * ticker runs knows the same settings as the web app.
 */
final class ComposeEnvironmentTest extends TestCase
{
    public function test_every_service_on_the_application_image_shares_the_journals_environment(): void
    {
        $this->assertNoResults(ArchitectureTester::findingsOf(ComposeEnvironmentValidator::class));
    }

    public function test_a_service_without_the_shared_environment_is_caught(): void
    {
        $fixture = base_path('tests/Fixtures/Architecture/Compose/missing-environment.yaml');

        $this->assertSame(['queue'], ArchitectureTester::findings(ComposeEnvironmentValidator::class, [$fixture]));
    }
}
