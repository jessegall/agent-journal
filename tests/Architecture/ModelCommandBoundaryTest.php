<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\ModelCommandBoundaryValidator;

/**
 * A model knows nothing of commands: no Models class imports from the bus, its contracts or a Commands namespace.
 * The command rule records store commands themselves.
 */
final class ModelCommandBoundaryTest extends TestCase
{
    public function test_no_model_imports_from_the_bus_or_a_commands_namespace(): void
    {
        $this->assertNoResults(ArchitectureTester::findingsOf(ModelCommandBoundaryValidator::class));
    }
}
