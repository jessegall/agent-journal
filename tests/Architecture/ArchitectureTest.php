<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;

/**
 * Every architecture rule that judges the project itself, each read from the architecture tester's one walk, which
 * runs while the first architecture test of a process is set up; each rule then judges within the usual two seconds.
 */
final class ArchitectureTest extends TestCase
{
    /**
     * @param  class-string<ArchitectureValidator<mixed>>  $validator
     */
    #[DataProvider('validators')]
    public function test_the_project_keeps_the_rule(string $validator): void
    {
        $findings = ArchitectureTester::findingsOf($validator);

        $this->assertNoResults($findings, ArchitectureTester::messageOf($validator));
    }

    /**
     * @return iterable<string, array{class-string<ArchitectureValidator<mixed>>}>
     */
    public static function validators(): iterable
    {
        foreach (ArchitectureTester::validators() as $validator) {
            yield class_basename($validator) => [$validator];
        }
    }
}
