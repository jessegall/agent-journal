<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestedSubjects\src\Http\Controllers;

/**
 * A controller whose test sends no request.
 */
final readonly class UncalledController
{
    public function __invoke(): void {}
}
