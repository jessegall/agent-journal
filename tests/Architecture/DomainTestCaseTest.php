<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\DomainTestCaseValidator;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Each domain with machinery tests has its own TestCase, Domain\<Name>\Tests\TestCase extending the shared
 * Tests\TestCase, and every machinery test of the domain extends it; a unit test may stay on PHPUnit's own TestCase.
 */
#[TimeLimit(seconds: 15, reason: 'It parses the project files it judges.')]
final class DomainTestCaseTest extends TestCase
{
    public function test_every_domain_machinery_test_extends_its_domains_test_case(): void
    {
        $wrong = ArchitectureTester::findingsOf(DomainTestCaseValidator::class);

        $this->assertSame([], $wrong);
    }
}
