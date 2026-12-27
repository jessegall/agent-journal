<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestedSubjects\src\Http\Controllers;

/**
 * A controller its test sends a request.
 */
final readonly class CalledController
{
    public function __invoke(): void {}
}
