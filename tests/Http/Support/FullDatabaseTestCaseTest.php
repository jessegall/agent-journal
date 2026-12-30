<?php

declare(strict_types=1);

namespace Tests\Http\Support;

use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Tests\Everything\FullDatabaseTestCase;
use Tests\Support\Attributes\TestSubject;

/**
 * The suite of everything runs only when asked for; this loads its base in every run, so a clash of its traits shows.
 */
#[TestSubject(FullDatabaseTestCase::class)]
final class FullDatabaseTestCaseTest extends TestCase
{
    public function test_the_base_of_the_suite_of_everything_loads_with_all_its_traits(): void
    {
        $this->assertTrue(new ReflectionClass(FullDatabaseTestCase::class)->isAbstract());
    }
}
