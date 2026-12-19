<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestSubjects;

use App\Engine\Testing\Attributes\ScriptTest;
use App\Engine\Testing\EngineTestCase;

#[ScriptTest('domain/Projects/resources/terminal/project-tools.sh')]
final class ScriptNamedTest extends EngineTestCase
{
    public function test_it_runs(): void
    {
        $this->assertTrue(true);
    }
}
