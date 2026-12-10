<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestsIntoValidators\Tests;

use Tests\Architecture\TestCase;
use Tests\Fixtures\TestsIntoValidators\Engine\SampleTester;
use Tests\Fixtures\TestsIntoValidators\Validators\ShoutValidator;

/**
 * No file shouts.
 */
final class ShoutTest extends TestCase
{
    public function test_no_file_shouts(): void
    {
        $found = SampleTester::findingsOf(ShoutValidator::class);

        $this->assertSame([], $found);
    }
}
