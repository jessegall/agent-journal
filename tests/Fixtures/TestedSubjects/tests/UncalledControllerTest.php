<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestedSubjects\tests;

use Tests\Fixtures\TestedSubjects\src\Http\Controllers\UncalledController;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Calls everything but the controller.
 */
#[TestSubject(UncalledController::class)]
final class UncalledControllerTest extends EngineTestCase
{
    public function test_the_controller_exists(): void
    {
        $this->assertTrue(class_exists(collect([UncalledController::class])->get(0)));
    }
}
