<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Toolkits\Commands\ImportToolkitCatalog\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Enums\ProbeStatus;
use Domain\Toolkits\Tests\Support\RequestsToolkitBuilds;
use Domain\Toolkits\Tests\Support\WorksToolkitAttempts;
use Domain\Toolkits\ToolkitsApi;

#[Tests(ToolkitsApi::class)]
final class ToolkitsApiTest extends EngineTestCase
{
    use RequestsToolkitBuilds;
    use WorksToolkitAttempts;

    private const string SECRET = 'secret-1';

    public function test_a_proof_finds_the_build_that_made_its_image(): void
    {
        $this->actor();
        $this->useDockerStandIn();
        $this->holdBuilds();
        $this->dispatch(new ImportToolkitCatalogueCommand());
        $this->observeTarget('claude');
        $this->requestBuild(['search@1']);

        $build = $this->buildsOf(['search@1'])->sole();

        $this->claim($build, self::SECRET);

        $this->probe($build, 1, self::SECRET, 'rg', ProbeStatus::Passed);
        $this->probe($build, 1, self::SECRET, 'fd', ProbeStatus::Passed);

        $this->finish($build, 1, self::SECRET);

        $proof = $build->firstAttemptsNumbered(1)->get()->proof_digest->get();
        $toolkits = $this->domain(ToolkitsApi::class);

        $this->assertSame($build->id, $toolkits->buildOfProof($proof)->get()->id);
        $this->assertTrue($toolkits->buildOfProof(str_repeat('f', 64))->isEmpty());
    }
}
