<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestedSubjects\tests;

use Tests\Fixtures\TestedSubjects\src\Http\Controllers\CalledController;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Sends the controller a request.
 */
#[TestSubject(CalledController::class)]
final class CalledControllerTest extends EngineTestCase
{
    public function test_the_controller_answers(): void
    {
        $this->withToken('a-token')->post('/called')->assertOk();
    }
}
