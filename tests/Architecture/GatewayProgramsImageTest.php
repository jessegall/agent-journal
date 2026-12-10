<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\GatewayProgramsImageValidator;

/**
 * The app, the development container and the share service each carry the pinned gateway programs, so the setup check
 * and the login of a gateway run wherever the journal runs; each program is copied from its own stage, ahead of the
 * code, so a code change leaves that layer cached.
 */
final class GatewayProgramsImageTest extends TestCase
{
    public function test_every_image_the_journal_runs_in_carries_the_gateway_programs_ahead_of_the_code(): void
    {
        $this->assertNoResults(ArchitectureTester::findingsOf(GatewayProgramsImageValidator::class));
    }

    public function test_programs_copied_into_the_share_service_alone_or_after_the_code_are_caught(): void
    {
        $fixture = base_path('tests/Fixtures/Architecture/Dockerfiles/gateways-in-share-only.Dockerfile');
        $faults = ArchitectureTester::findings(GatewayProgramsImageValidator::class, [$fixture]);

        $this->assertCount(5, $faults);
    }
}
